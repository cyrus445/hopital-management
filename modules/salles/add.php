<?php
/**
 * Ajouter une nouvelle salle/chambre
 */

define('BASE_URL', '/hopital-management/');
$pageTitle = 'Ajouter une salle';

require_once '../../config/database.php';
require_once '../../includes/header.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupère les données du formulaire
    $nom_salle = trim($_POST['nom_salle'] ?? '');
    $type_salle = trim($_POST['type_salle'] ?? '');
    $capacite = intval($_POST['capacite'] ?? 0);
    $statut = trim($_POST['statut'] ?? 'Disponible');
    
    // Valide chaque champ
    if (empty($nom_salle)) $errors[] = "Le nom de la salle est obligatoire.";
    elseif (strlen($nom_salle) > 100) $errors[] = "Le nom ne doit pas dépasser 100 caractères.";
    
    if (empty($type_salle)) $errors[] = "Le type de salle est obligatoire.";
    elseif (!in_array($type_salle, ['Salle de consultation', 'Chambre simple', 'Chambre double', 'Chirurgie', 'Urgences', 'Réanimation', 'Pédiatrie'])) 
        $errors[] = "Type de salle invalide.";
    
    if ($capacite <= 0) $errors[] = "La capacité doit être au moins 1.";
    elseif ($capacite > 50) $errors[] = "La capacité ne peut pas dépasser 50.";
    
    if (!in_array($statut, ['Disponible', 'Occupée', 'En nettoyage'])) 
        $errors[] = "Statut invalide.";
    
    // Vérifie que le nom de salle n'existe pas déjà
    if (!valueExists('salle', 'nom_salle', $nom_salle) === false && empty($errors)) {
        // Si la requête retourne true, le nom existe déjà
        if (valueExists('salle', 'nom_salle', $nom_salle)) {
            $errors[] = "Cette salle existe déjà.";
        }
    }
    
    // Si pas d'erreurs, insère la salle
    if (empty($errors)) {
        try {
            $sql = "INSERT INTO salle (nom_salle, type_salle, capacite, statut) VALUES (:nom, :type, :cap, :statut)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nom' => $nom_salle,
                ':type' => $type_salle,
                ':cap' => $capacite,
                ':statut' => $statut
            ]);
            
            $id_salle = $pdo->lastInsertId();
            
            // Journalise l'action
            journaliserAction('salle', $id_salle, 'INSERT', "Création de la salle: $nom_salle");
            
            $success = true;
            // Redirige vers la page de liste
            rediriger(BASE_URL . 'modules/salles/');
        } catch (PDOException $e) {
            $errors[] = "Erreur lors de la création: " . $e->getMessage();
        }
    }
}

?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <h2 class="mb-4"><i class="fas fa-plus me-2"></i>Ajouter une nouvelle salle</h2>
        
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
                               value="<?php echo htmlspecialchars($_POST['nom_salle'] ?? ''); ?>" 
                               placeholder="Ex: Salle 101, Chirurgie A" required>
                        <small class="form-text text-muted">Identifiant unique de la salle</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="type_salle" class="form-label">Type de salle <span class="text-danger">*</span></label>
                        <select class="form-select" id="type_salle" name="type_salle" required>
                            <option value="">-- Sélectionner un type --</option>
                            <option value="Salle de consultation" <?php echo ($_POST['type_salle'] ?? '') === 'Salle de consultation' ? 'selected' : ''; ?>>Salle de consultation</option>
                            <option value="Chambre simple" <?php echo ($_POST['type_salle'] ?? '') === 'Chambre simple' ? 'selected' : ''; ?>>Chambre simple</option>
                            <option value="Chambre double" <?php echo ($_POST['type_salle'] ?? '') === 'Chambre double' ? 'selected' : ''; ?>>Chambre double</option>
                            <option value="Chirurgie" <?php echo ($_POST['type_salle'] ?? '') === 'Chirurgie' ? 'selected' : ''; ?>>Chirurgie</option>
                            <option value="Urgences" <?php echo ($_POST['type_salle'] ?? '') === 'Urgences' ? 'selected' : ''; ?>>Urgences</option>
                            <option value="Réanimation" <?php echo ($_POST['type_salle'] ?? '') === 'Réanimation' ? 'selected' : ''; ?>>Réanimation</option>
                            <option value="Pédiatrie" <?php echo ($_POST['type_salle'] ?? '') === 'Pédiatrie' ? 'selected' : ''; ?>>Pédiatrie</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="capacite" class="form-label">Capacité (nombre de lits) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="capacite" name="capacite" 
                               value="<?php echo htmlspecialchars($_POST['capacite'] ?? ''); ?>" 
                               min="1" max="50" required>
                        <small class="form-text text-muted">Entre 1 et 50 lits</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="statut" class="form-label">Statut initial <span class="text-danger">*</span></label>
                        <select class="form-select" id="statut" name="statut" required>
                            <option value="Disponible" <?php echo ($_POST['statut'] ?? 'Disponible') === 'Disponible' ? 'selected' : ''; ?>>Disponible</option>
                            <option value="Occupée" <?php echo ($_POST['statut'] ?? '') === 'Occupée' ? 'selected' : ''; ?>>Occupée</option>
                            <option value="En nettoyage" <?php echo ($_POST['statut'] ?? '') === 'En nettoyage' ? 'selected' : ''; ?>>En nettoyage</option>
                        </select>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="index.php" class="btn btn-secondary">Annuler</a>
                        <button type="submit" class="btn btn-hospital"><i class="fas fa-save me-1"></i>Ajouter la salle</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
