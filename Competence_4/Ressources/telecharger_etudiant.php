<?php
// Chemin exact vers votre fichier EtudiantRepository.php
$fichier = '../../Competence_4/Ressources/EtudiantRepository.php';

if (file_exists($fichier)) {
    // En-têtes pour forcer le téléchargement du code source
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="EtudiantRepository.php"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($fichier));
    
    // Nettoyage du tampon de sortie pour éviter les erreurs de fichier corrompu
    if (ob_get_level()) {
        ob_end_clean();
    }
    
    // Envoi du fichier
    readfile($fichier);
    exit;
} else {
    http_response_code(404);
    echo "Erreur : Le fichier EtudiantRepository.php est introuvable.";
}
