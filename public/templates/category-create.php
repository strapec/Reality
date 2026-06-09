<?php

require_once '../../app/core/App.php';
App::init();

// Inicializácia pripojenia k databáze
$db = null;
try {
    $db = (new Database())->getConnection();
} catch (Exception $e) {
    die("Chyba pripojenia k databáze: " . $e->getMessage());
}

// spracovanie formulára (CREATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');

    // Kontrola, či užívateľ naozaj niečo zadal
    if ($name !== '') {
        if ($db) {
            try {
                // PRIAMY ZÁPIS DO DATABÁZY:
                // SQL príkaz vloží názov do tabuľky categories a stĺpca name
                $stmt = $db->prepare("INSERT INTO categories (name) VALUES (:name)");
                $stmt->execute(['name' => $name]);
                
            } catch (Exception $e) {
                // Ak by nastala chyba (napr. stĺpec sa volá inak), vypíše ju na obrazovku
                die("Chyba pri zápise do databázy: " . $e->getMessage());
            }
        }

        // Bezpečné presmerovanie pomocou čistého PHP (odstránená chyba s Redirect)
        header("Location: admin.php");
        exit;
    }
}
include 'partials/header-admin.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1 class="greeting">Pridať Kategóriu</h1>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Pridaj novú kategóriu.</h3>
            </div>
            <span class="badge badge-green">Vytvoriť</span>
        </div>

        <form method="POST" style="padding:0 1.5rem 1.5rem;">

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px,1fr)); gap:1rem; margin-bottom:1.5rem;">
                <div>
                    <label>Názov kategórie</label>
                    <input 
                        type="text" 
                        name="name"
                        placeholder="Napr. Rodinný dom, Byt"
                        required
                        style="width:100%; padding:0.85rem 1rem;"
                    >
                </div>
            </div>

            <div style="display:flex; gap:0.75rem;">
                <button type="submit" class="btn">Uložiť</button>
                <a href="admin.php" class="btn btn-ghost">Zrušiť</a>
            </div>

        </form>
    </div>
</main>

<?php include 'partials/footer-admin.php'; ?>