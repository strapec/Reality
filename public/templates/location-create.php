<?php
// 1. POISTKA PROTI DUPLICITE: Session musí začať na úplne prvom riadku
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../app/core/App.php';
App::init();

// Kontrola prihlásenia - ak nie je užívateľ prihlásený, smer login
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    $redirect = new Redirect('login.php');
    $redirect->redirect();
}

// Inicializácia modelu Lokácie
$locationModel = new Location();

// Spracovanie formulára (CREATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');

    // Kontrola, či užívateľ naozaj niečo zadal
    if ($name !== '') {
        // Volanie metódy z modelu, ktorá zabezpečí zápis do DB
        $locationModel->create($name);

        // Bezpečné presmerovanie späť na admin.php pomocou objektu Redirect
        $redirect = new Redirect('admin.php');
        $redirect->redirect();
    }
}

// 2. KONTROLA DUPLICITY: Ak ti horná lišta svieti 2x, vymaž tento riadok nižšie
include 'partials/header-admin.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1 class="greeting">Vytvoriť Lokalitet</h1>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Formulár na vytvorenie novej lokality</h3>
            </div>
            <span class="badge badge-green" style="background-color: #22c55e; color: white; padding: 0.25rem 0.5rem; border-radius: 0.25rem; font-size: 0.75rem; font-weight: bold;">Vytvoriť</span>
        </div>

        <form method="POST" style="padding:0 1.5rem 1.5rem;">

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px,1fr)); gap:1rem; margin-bottom:1.5rem;">
                <div>
                    <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Názov lokality</label>
                    <input 
                        type="text" 
                        name="name"
                        placeholder="Napr. Okres Nitra, Bratislava"
                        required
                        style="width:100%; padding:0.85rem 1rem; border: 1px solid #ccc; border-radius: 0.375rem;"
                    >
                </div>
            </div>

            <div style="display:flex; gap:0.75rem;">
                <button type="submit" class="btn" style="background-color: #22c55e; color: white; border: none; padding: 0.85rem 2rem; border-radius: 0.375rem; font-weight: bold; cursor: pointer;">
                    Uložiť
                </button>
                <a href="admin.php" class="btn btn-ghost" style="background-color: #ef4444; color: white; text-decoration: none; padding: 0.85rem 2rem; border-radius: 0.375rem; font-weight: bold; text-align: center;">
                    Zrušiť
                </a>
            </div>

        </form>
    </div>
</main>

<?php include 'partials/footer-admin.php'; ?>