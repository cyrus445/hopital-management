<?php
/**
 * Modifier les détails d'une salle
 */

define('BASE_URL', '/hopital-management/');
$pageTitle = 'Modifier une salle';

require_once '../../config/database.php';
require_once '../../includes/header.php';

// Récupère l'ID de la salle
$id_salle = intval($_GET['id'] ?? 0);

// Charge les données de la salle
$salle = fetchOne("SELECT * FROM salle WHERE id_salle = :id", [':id' => $id_salle]);

if (!$salle) {
    die('<div class="alert alert-danger m-3">Salle non trouvée.</div>');
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupère les données du formulaire
    $nom_salle = trim($_POST['nom_salle'] ?? '');
    $type_salle = trim($_POST['type_salle'] ?? '');
    $capacite = intval($_POST['capacite'] ?? 0);
    $statut = trim($_POST['statut'] ?? '');
    
    // Valide chaque champ
    if (empty($nom_salle)) $errors[] = "Le nom de la salle est obligatoire.";
    elseif (strlen($nom_salle) > 100) $errors[] = "Le nom ne doit pas dépasser 100 caractères.";
    
    if (empty($type_salle)) $errors[] = "Le type de salle est obligatoire.";
    elseif (!in_array($type_salle, ['Salle de consultation', 'Chambre simple', 'Chambre double', 'Chirurgie', 'Urgences', 'Réanimation', 'Pédiatrie'])) 
        $errors[] = "Type de salle invalide.";
    
    if ($capacite <= 0) $errors[] = "La capacité doit être au moins 1.";
    elseif ($capacite > 50) $errors[] = "La capacité ne peut pas dépasser 50.";
    
    if (empty($statut)) $errors[] = "Le statut est obligatoire.";
    elseif (!in_array($statut, ['Disponible', 'Occupée', 'En nettoyage'])) 
        $errors[] = "Statut invalide.";
    
    // Vérifie que le nouveau nom n'existe pas déjà (sauf pour la même salle)
    if ($nom_salle !== $salle['nom_salle'] && valueExists('salle', 'nom_salle', $nom_salle)) {
        $errors[] = "Ce nom de salle est déjà utilisé.";
    }
    
    // Si pas d'erreurs, met à jour la salle
    if (empty($errors)) {
        try {
            $anciennesValeurs = [
                'nom_salle' => $salle['nom_salle'],
                'type_salle' => $salle['type_salle'],
                'capacite' => $salle['capacite'],
                'statut' => $salle['statut']
            ];
            
            $sql = "UPDATE salle SET nom_salle = :nom, type_salle = :type, capacite = :cap, statut = :statut WHERE id_salle = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nom' => $nom_salle,
                ':type' => $type_salle,
                ':cap' => $capacite,
                ':statut' => $statut,
                ':id' => $id_salle
            ]);
            
            $nouvellesValeurs = [
                'nom_salle' => $nom_salle,
                'type_salle' => $type_salle,
                'capacite' => $capacite,
                'statut' => $statut
            ];
            
            // Journalise l'action
            journaliserAction('salle', $id_salle, 'UPDATE', "Modification de la salle: $nom_salle", $anciennesValeurs, $nouvellesValeurs);
            
            $success = true;
            // Redirige vers la page de liste
            rediriger(BASE_URL . 'modules/salles/');
        } catch (PDOException $e) {
            $errors[] = "Erreur lors de la modification: " . $e->getMessage();
        }
    }
}

?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <h2 class="mb-4"><i class="fas fa-edit me-2"></i>Modifier la salle: <?php echo htmlspecialchars($salle['nom_salle']); ?></h2>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Erreurs rencontrées :</strong>
                <ul class="mb-0">
                    <?php foreach ($errors as $e): ?>
                        <li><?php echo htmlspecialchars($e); ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card shadow-sm">
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="nom_salle" class="form-label">Nom de la salle <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nom_salle" name="nom_salle" 
                               value="<?php echo htmlspecialchars($salle['nom_salle']); ?>" 
                               placeholder="Ex: Salle 101" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="type_salle" class="form-label">Type de salle <span class="text-danger">*</span></label>
                        <select class="form-select" id="type_salle" name="type_salle" required>
                            <option value="">-- Sélectionner un type --</option>
                            <option value="Salle de consultation" <?php echo $salle['type_salle'] === 'Salle de consultation' ? 'selected' : ''; ?>>Salle de consultation</option>
                            <option value="Chambre simple" <?php echo $salle['type_salle'] === 'Chambre simple' ? 'selected' : ''; ?>>Chambre simple</option>
                            <option value="Chambre double" <?php echo $salle['type_salle'] === 'Chambre double' ? 'selected' : ''; ?>>Chambre double</option>
                            <option value="Chirurgie" <?php echo $salle['type_salle'] === 'Chirurgie' ? 'selected' : ''; ?>>Chirurgie</option>
                            <option value="Urgences" <?php echo $salle['type_salle'] === 'Urgences' ? 'selected' : ''; ?>>Urgences</option>
                            <option value="Réanimation" <?php echo $salle['type_salle'] === 'Réanimation' ? 'selected' : ''; ?>>Réanimation</option>
                            <option value="Pédiatrie" <?php echo $salle['type_salle'] === 'Pédiatrie' ? 'selected' : ''; ?>>Pédiatrie</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="capacite" class="form-label">Capacité (nombre de lits) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="capacite" name="capacite" 
                               value="<?php echo htmlspecialchars($salle['capacite']); ?>" 
                               min="1" max="50" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="statut" class="form-label">Statut <span class="text-danger">*</span></label>
                        <select class="form-select" id="statut" name="statut" required>
                            <option value="">-- Sélectionner --</option>
                            <option value="Disponible" <?php echo $salle['statut'] === 'Disponible' ? 'selected' : ''; ?>>Disponible</option>
                            <option value="Occupée" <?php echo $salle['statut'] === 'Occupée' ? 'selected' : ''; ?>>Occupée</option>
                            <option value="En nettoyage" <?php echo $salle['statut'] === 'En nettoyage' ? 'selected' : ''; ?>>En nettoyage</option>
                        </select>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Note:</strong> La capacité actuelle est de <?php echo $salle['capacite']; ?> lit(s).
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="index.php" class="btn btn-secondary">Annuler</a>
                        <button type="submit" class="btn btn-hospital"><i class="fas fa-save me-1"></i>Enregistrer les modifications</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
