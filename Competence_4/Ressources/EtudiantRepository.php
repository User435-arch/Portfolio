<?php

require_once __DIR__ . '/../core/Repository.php';
require_once __DIR__ . '/../entities/EtudiantEntity.php';

class EtudiantRepository {
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Repository::getInstance()->getPDO();
    }
    
    public function addEtudiant(EtudiantEntity $e, array $raw): void {
        $pdo = $this->pdo   ;
        $pdo->beginTransaction();

        try {
            // TABLE 1 : Candidat
            $sqlCand = "INSERT INTO Candidat (anneeCand, numCand, nomCand, prenomCand, civiliteCand, profilCand, bourseCand, noteGlobale, noteFicheAvenir, noteLycee, noteDossier, commentaire) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ON CONFLICT (anneeCand, numCand) DO UPDATE SET nomCand = EXCLUDED.nomCand";
            $pdo->prepare($sqlCand)->execute([
                $e->getAnneeCand(), $e->getNumCand(), $e->getNomCand(), $e->getPrenomCand(),
                $e->getCiviliteCand(), $e->getProfilCand(), $e->getBourseCand(),
                $e->getNoteGlobale(), $e->getNoteFicheAvenir(), $e->getNoteLycee(),
                $e->getNoteDossier(), $e->getCommentaire()
            ]);

            // TABLE 2 : EtablissementOrigine
            $sqlEtab = "INSERT INTO EtablissementOrigine (nomEtab, libCommuneEtab, codePostalCommuneEtab, libDepartementEtab, libPaysEtab, anneeCand, numCand)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                        ON CONFLICT DO NOTHING";
            $pdo->prepare($sqlEtab)->execute([
                (string)$raw['Nom Etablissement origine 2024/2025'],
                (string)$raw['Commune Etablissement origine - Libellé 2024/2025'],
                (string)$raw['Commune Etablissement origine - CodePostal 2024/2025'],
                (string)$raw['Département Etablissement origine - Libellé 2024/2025'],
                (string)$raw['Pays Etablissement origine - Libellé 2024/2025'],
                $e->getAnneeCand(), $e->getNumCand()
            ]);

            // TABLE 3 : Diplome
            $sqlDipl = "INSERT INTO Diplome (codeSerieDipl, libSerieDipl, codeTypeDipl, libTypeDipl, anneeCand, numCand)
                        VALUES (?, ?, ?, ?, ?, ?)";
            $pdo->prepare($sqlDipl)->execute([
                (string)$raw['Série Diplôme - Code'] ?? '',
                (string)$raw['Série Diplôme - Libellé'] ?? '',
                (int)($raw['Type Diplôme - Code'] ?? 0), // Cast forcé en INT
                (string)$raw['Type Diplôme - Libellé'] ?? '',
                $e->getAnneeCand(),
                $e->getNumCand()
            ]);

            // TABLE 4 : Specialites
            $sqlSpe = "INSERT INTO Specialites (libSpe, combSpeTerminale, speAbandonPremiere, anneeCand, numCand)
                    VALUES (?, ?, ?, ?, ?)";
            $pdo->prepare($sqlSpe)->execute([
                (string)($raw['Spécialité - Libellé'] ?? 'N/A'),
                (string)($raw['Combinaison des enseignements de spécialité en Terminale'] ?? 'N/A'),
                (string)($raw['Enseignement De spécialité abandonné en Première'] ?? 'N/A'),
                $e->getAnneeCand(), 
                $e->getNumCand()
            ]);

            $pdo->commit();
        } catch (Exception $ex) {
            $pdo->rollBack();
            throw $ex;
        }
    }

    // Récupère tout les candidats en fonction d'une année avec les données liées
    public function findEtudiantByYear(int $annee): array
    {
        $sql = "SELECT
            c.anneeCand,
            c.numCand,
            c.civiliteCand,
            c.nomCand,
            c.prenomCand,
            c.profilCand,
            c.bourseCand,
            c.noteGlobale,
            c.noteFicheAvenir,
            c.noteLycee,
            c.noteDossier,
            c.commentaire,
            c.traiter,
            e.nomEtab,
            e.libCommuneEtab,
            e.codePostalCommuneEtab,
            e.libDepartementEtab,
            e.libPaysEtab,
            d.codeSerieDipl,
            d.libSerieDipl,
            d.codeTypeDipl,
            d.libTypeDipl
        FROM Candidat c
        LEFT JOIN EtablissementOrigine e ON c.anneeCand = e.anneeCand AND c.numCand = e.numCand
        LEFT JOIN Diplome d ON c.anneeCand = d.anneeCand AND c.numCand = d.numCand
        WHERE c.anneeCand = :annee
        ORDER BY c.noteDossier DESC NULLS LAST";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':annee' => $annee]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Récupère toute les années différentes des demandes
    public function getAllYear(): array
    {
        // On récupère uniquement la colonne des années
        $stmt = $this->pdo->prepare("SELECT DISTINCT anneeCand FROM Candidat ORDER BY anneeCand DESC");
        $stmt->execute();

        // FETCH_COLUMN transforme [['annee' => 2024]] en [2024]
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    // Récupère les candidats d'une année avec les données liées pour l'export
    public function findEtudiantByYearForExport(int $annee) {
        $sql = "SELECT 
            c.numCand AS \"Candidat - Code\",
            c.nomCand AS \"Candidat - Nom\",
            c.prenomCand AS \"Candidat - Prénom\",
            c.civiliteCand AS \"Civilité\",
            c.profilCand AS \"Profil Candidat - Libellé\",
            c.bourseCand AS \"Candidat boursier - Code\",
            '' AS \"Filiere (pour scolarité du supérieur)- Libellé 2024/2025\", -- Vide si non en BDD
            '' AS \"Formation - Libellé (Saisie manuelle) 2024/2025\",
            '' AS \"Spécialité / Mention - Libellé  2024/2025\",
            e.nomEtab AS \"Nom Etablissement origine 2024/2025\",
            e.libCommuneEtab AS \"Commune Etablissement origine - Libellé 2024/2025\",
            e.codePostalCommuneEtab AS \"Commune Etablissement origine - CodePostal 2024/2025\",
            e.libDepartementEtab AS \"Département Etablissement origine - Libellé 2024/2025\",
            e.libPaysEtab AS \"Pays Etablissement origine - Libellé 2024/2025\",
            d.codeTypeDipl AS \"Type Diplôme - Code\",
            d.libTypeDipl AS \"Type Diplôme - Libellé\",
            d.codeSerieDipl AS \"Série Diplôme - Code\",
            d.libSerieDipl AS \"Série Diplôme - Libellé\",
            s.libSpe AS \"Spécialité - Libellé\",
            s.combSpeTerminale AS \"Combinaison des enseignements de spécialité en Terminale\",
            s.speAbandonPremiere AS \"Enseignement De spécialité abandonné en Première\",
            c.noteGlobale AS \"Note Globale Calculée\",
            c.noteFicheAvenir AS \"Note Fiche Avenir\",
            c.noteLycee AS \"Note Lycée calculée\",
            c.noteDossier AS \"Note Dossier\",
            c.commentaire AS \"Commentaire\"
        FROM Candidat c
        LEFT JOIN EtablissementOrigine e ON c.anneeCand = e.anneeCand AND c.numCand = e.numCand
        LEFT JOIN Diplome d ON c.anneeCand = d.anneeCand AND c.numCand = d.numCand
        LEFT JOIN Specialites s ON c.anneeCand = s.anneeCand AND c.numCand = s.numCand
        WHERE c.anneeCand = :annee
        ORDER BY c.numCand ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['annee' => $annee]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}