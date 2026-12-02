<?php

namespace Model;
use PDOException, PDO;

class ModelAlbum extends Model {
    //ATTRIBUTS
    private ?int $id = null;
    private ?string $title = null;
    private ?string $date = null;
    private ?int $idAccesType = null;
    private ?int $idUser = null;

    //GETTERS ET SETTERS
    public function getId(): ?int {
        return $this->id;
    }

    public function setId(?int $id): self {
        $this->id = $id;
        return $this;
    }

    public function getTitle(): ?string {
        return $this->title;
    }

    public function setTitle(?string $title): self {
        $this->title = $title;
        return $this;
    }

    public function getDate(): ?string {
        return $this->date;
    }

    public function setDate(?string $date): self {
        $this->date = $date;
        return $this;
    }

    public function getIdAccesType(): ?int {
        return $this->idAccesType;
    }

    public function setIdAccesType(?int $idAccesType): self {
        $this->idAccesType = $idAccesType;
        return $this;
    }

    public function getIdUser(): ?int {
        return $this->idUser;
    }

    public function setIdUser(?int $idUser): self {
        $this->idUser = $idUser;
        return $this;
    }

    //METHODS
    //Crée l'album (la date est mise par MySQL : DEFAULT CURRENT_DATE)
    public function create(): ?int {
        try {
            $req = $this->getDb()->prepare("INSERT INTO album (title, id_acces_type, id_user) VALUES (?,?,?)");
            $req->bindParam(1, $this->title, PDO::PARAM_STR);
            $req->bindParam(2, $this->idAccesType, PDO::PARAM_INT);
            $req->bindParam(3, $this->idUser, PDO::PARAM_INT);

            $req->execute();

            $this->id = (int) $this->getDb()->lastInsertId();
            return $this->id;

        } catch (PDOException $error) {
            //On n'affiche pas l'erreur à l'utilisateur (fuite d'informations), on la garde dans le log
            error_log($error->getMessage());
            return null;
        }
    }

    //Albums d'un utilisateur, avec leur 1re photo. $limit facultatif (null = tous)
    public function findByUser(int $idUser, ?int $limit = null): array {
        $sql = "SELECT album.id_album, album.title, (SELECT photo.url_photo FROM to_contain JOIN photo ON photo.id_photo = to_contain.id_photo WHERE to_contain.id_album = album.id_album ORDER BY photo.id_photo ASC LIMIT 1) AS url_photo FROM album WHERE album.id_user = :idUser ORDER BY album.date_album DESC, album.id_album DESC";

        //On n'ajoute le LIMIT que si une limite est demandée
        if ($limit !== null) {
            $sql .= " LIMIT :limit";
        }

        $req = $this->getDb()->prepare($sql);
        $req->bindValue(':idUser', $idUser, PDO::PARAM_INT);

        if ($limit !== null) {
            $req->bindValue(':limit', $limit, PDO::PARAM_INT);
        }

        $req->execute();
        return $req->fetchAll(PDO::FETCH_ASSOC);
    }

    //Charge un album dans l'objet, SEULEMENT s'il appartient à $idUser (protection IDOR)
    public function findById(int $idAlbum, int $idUser): ?self {
        $req = $this->getDb()->prepare(
            "SELECT id_album, title, date_album, id_acces_type, id_user FROM album WHERE id_album = ? AND id_user = ?");
        $req->execute([$idAlbum, $idUser]);
        $data = $req->fetch(PDO::FETCH_ASSOC);

        //Aucune ligne : l'album n'existe pas OU n'appartient pas à cet utilisateur
        if (!$data) {
            return null;
        }

        //On remplit l'objet avec les valeurs de la base
        $this->setId((int) $data['id_album'])
            ->setTitle($data['title'])
            ->setDate($data['date_album'])
            ->setIdAccesType((int) $data['id_acces_type'])
            ->setIdUser((int) $data['id_user']);

        return $this;
    }

    //Photos d'un album (à appeler APRÈS findById(), qui a vérifié le propriétaire)
    public function findPhotos(int $idAlbum): array {
        $req = $this->getDb()->prepare(
            "SELECT photo.id_photo, photo.url_photo FROM photo JOIN to_contain ON to_contain.id_photo = photo.id_photo WHERE to_contain.id_album = ? ORDER BY photo.id_photo ASC");
        $req->execute([$idAlbum]);
        return $req->fetchAll(PDO::FETCH_ASSOC);
    }

    //Met à jour le titre et la visibilité
    public function update(): bool {
        try {
            $req = $this->getDb()->prepare(
                "UPDATE album SET title = ?, id_acces_type = ? WHERE id_album = ? AND id_user = ?");
            $req->bindParam(1, $this->title, PDO::PARAM_STR);
            $req->bindParam(2, $this->idAccesType, PDO::PARAM_INT);
            $req->bindParam(3, $this->id, PDO::PARAM_INT);
            $req->bindParam(4, $this->idUser, PDO::PARAM_INT);
            $req->execute();
            return true;

        } catch (PDOException $error) {
            error_log($error->getMessage());
            return false;
        }
    }

    //Supprime l'album, ses liens photos et ses photos devenues orphelines : tout ou rien (transaction)
    public function delete(int $idAlbum, int $idUser): bool {
        try {
            $this->getDb()->beginTransaction();

            //1. On récupère les id des photos de l'album AVANT de supprimer les liens
            $req = $this->getDb()->prepare("SELECT id_photo FROM to_contain WHERE id_album = ?");
            $req->execute([$idAlbum]);
            $idsPhotos = $req->fetchAll(PDO::FETCH_COLUMN);

            //2. Les liens album <-> photos
            $req = $this->getDb()->prepare("DELETE FROM to_contain WHERE id_album = ?");
            $req->execute([$idAlbum]);

            //3. L'album lui-même, SEULEMENT s'il appartient à l'utilisateur (IDOR)
            $req = $this->getDb()->prepare("DELETE FROM album WHERE id_album = ? AND id_user = ?");
            $req->execute([$idAlbum, $idUser]);

            //Aucune ligne supprimée : l'album n'existe pas ou n'est pas à lui → on annule tout
            if ($req->rowCount() === 0) {
                $this->getDb()->rollBack();
                return false;
            }

            //4. Les photos devenues orphelines
            foreach ($idsPhotos as $idPhoto) {
                $this->deleteOrphanPhoto((int) $idPhoto);
            }

            $this->getDb()->commit();
            return true;

        } catch (PDOException $error) {
            $this->getDb()->rollBack();
            error_log($error->getMessage());
            return false;
        }
    }

    //Retire UNE photo d'un album de l'utilisateur, puis la supprime si elle est orpheline
    public function deletePhoto(int $idAlbum, int $idPhoto, int $idUser): bool {
        try {
            $this->getDb()->beginTransaction();

            //1. On retire le lien, SEULEMENT si l'album appartient à l'utilisateur (IDOR)
            $req = $this->getDb()->prepare(
                "DELETE to_contain FROM to_contain JOIN album ON album.id_album = to_contain.id_album WHERE to_contain.id_album = ? AND to_contain.id_photo = ? AND album.id_user = ?");
            $req->execute([$idAlbum, $idPhoto, $idUser]);

            //Aucune ligne : la photo n'est pas dans cet album, ou l'album n'est pas à lui → on annule
            if ($req->rowCount() === 0) {
                $this->getDb()->rollBack();
                return false;
            }

            //2. La photo elle-même, si elle est devenue orpheline
            $this->deleteOrphanPhoto($idPhoto);

            $this->getDb()->commit();
            return true;

        } catch (PDOException $error) {
            $this->getDb()->rollBack();
            error_log($error->getMessage());
            return false;
        }
    }

    //Supprime une photo de la table photo SI plus aucun album ne la contient ET qu'elle n'est pas signalée
    //(utilisée par delete() et deletePhoto(), toujours à l'intérieur de leur transaction)
    private function deleteOrphanPhoto(int $idPhoto): void {
        $req = $this->getDb()->prepare(
            "DELETE FROM photo WHERE id_photo = ? AND NOT EXISTS (SELECT 1 FROM to_contain WHERE to_contain.id_photo = photo.id_photo) AND NOT EXISTS (SELECT 1 FROM report WHERE report.id_photo = photo.id_photo)");
        $req->execute([$idPhoto]);
    }
}
