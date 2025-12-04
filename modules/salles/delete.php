<?php
/**
 * Supprimer une salle
 */

define('BASE_URL', '/hopital-management/');
$pageTitle = 'Supprimer une salle';

require_once '../../config/database.php';
require_once '../../includes/header.php';

// Récupère l'ID de la salle
$id_salle = intval($_GET['id'] ?? 0);

// Charge les données de la salle
$salle = fetchOne("SELECT * FROM salle WHERE id_salle = :id", [':id' => $id_salle]);

if (!$salle) {
    die('<div class="alert alert-danger m-3">Salle non trouvée.</div>');
}

// Compte le nombre de patients actuellement dans cette salle
$patients_count = fetchOne("SELECT COUNT(*) as count FROM patient WHERE id_salle = :id AND statut != 'Sorti'", [':id' => $id_salle]);
$has_patients = $patients_count['count'] > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($has_patients) {
        die('<div class="alert alert-danger m-3">Impossible de supprimer une salle avec des patients actifs.</div>');
    }
    
    try {
        // Exécute la suppression
        executeQuery("DELETE FROM salle WHERE id_salle = :id", [':id' => $id_salle]);
        
        // Journalise l'action
        journaliserAction('salle', $id_salle, 'DELETE', "Suppression de la salle: {$salle['nom_salle']}", 
                         ['nom_salle' => $salle['nom_salle'], 'type_salle' => $salle['type_salle']], null);
        
        // Redirige vers la page de liste
        rediriger(BASE_URL . 'modules/salles/');
    } catch (PDOException $e) {
        $error = "Erreur lors de la suppression: " . $e->getMessage();
    }
}

?>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <h2 class="mb-4"><i class="fas fa-trash me-2 text-danger"></i>Supprimer une salle</h2>
        
        <?php if ($has_patients): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <strong>Opération impossible!</strong>
                Cette salle contient actuellement <?php echo $patients_count['count']; ?> patient(s) actif(s).
                <br>Vous devez d'abord libérer la salle en modifiant le statut des patients.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card border-danger shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Confirmer la suppression</h5>
                
                <p>Êtes-vous certain de vouloir supprimer cette salle ?</p>
                
                <div class="alert alert-warning mb-3">
                    <strong>Informations de la salle :</strong>
                    <ul class="mb-0 mt-2">
                        <li><strong>Nom:</strong> <?php echo htmlspecialchars($salle['nom_salle']); ?></li>
                        <li><strong>Type:</strong> <?php echo htmlspecialchars($salle['type_salle']); ?></li>
                        <li><strong>Capacité:</strong> <?php echo $salle['capacite']; ?> lit(s)</li>
                        <li><strong>Statut:</strong> <?php echo htmlspecialchars($salle['statut']); ?></li>
                    </ul>
                </div>
                
                <?php if (!$has_patients): ?>
                    <form method="POST">
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="index.php" class="btn btn-secondary">Annuler</a>
                            <button type="submit" class="btn btn-danger"><i class="fas fa-trash me-1"></i>Oui, supprimer</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="index.php" class="btn btn-secondary">Retour</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
