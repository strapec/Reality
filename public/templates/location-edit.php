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

// Zmena na model Location
$location = new Location();

// 1. NAJSKÔR SPRACUJEME FORMULÁR (Ak používateľ klikol na tlačidlo Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $name = trim($_POST['name'] ?? '');

    if ($id && $name !== '') {
        // Použitie modelu lokácie
        $location->update($id, $name);

        // Po úspešnom uložení presmerujeme na admin.php pomocou objektu Redirect
        $redirect = new Redirect('admin.php');
        $redirect->redirect();
    }
}

// 2. AŽ POTOM RIEŠIME ZOBRAZENIE FORMULÁRA (Načítanie z URL cez GET)
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    $redirect = new Redirect('admin.php');
    $redirect->redirect();
}

// Vyhľadanie lokácie
$loc = $location->find($id);

if (!$loc) {
    $redirect = new Redirect('admin.php');
    $redirect->redirect();
}

// Bezpečné vytiahnutie hodnôt z objektu alebo poľa pre formulár (upravené na ID_location)
$loc_id   = is_object($loc) ? ($loc->ID_location ?? $loc->id ?? 0) : ($loc['ID_location'] ?? $loc['id'] ?? 0);
$loc_name = is_object($loc) ? ($loc->name ?? '') : ($loc['name'] ?? '');

// 2. KONTROLA DUPLICITY: Ak ti horná lišta svieti 2x, vymaž tento riadok nižšie
include 'partials/header-admin.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1 class="greeting">Upraviť lokalitu</h1>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Formulár na úpravu lokality</h3>
            </div>
            <span class="badge badge-red" style="background-color: #ef4444; color: white; padding: 0.25rem 0.5rem; border-radius: 0.25rem; font-size: 0.75rem; font-weight: bold;">Upraviť</span>
        </div>

        <form method="POST" style="padding:0 1.5rem 1.5rem;">

            <input type="hidden" name="id" value="<?php echo htmlspecialchars($loc_id); ?>">

            <div style="margin-bottom: 1.5rem;">
                <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Názov Lokality</label>
                <input 
                    type="text" 
                    name="name"
                    value="<?php echo htmlspecialchars($loc_name); ?>"
                    required
                    style="width:100%; padding:0.85rem 1rem; border: 1px solid #ccc; border-radius: 0.375rem;"
                >
            </div>

            <div style="display:flex; gap:0.75rem;">
                <button type="submit" class="btn" style="background-color: #22c55e; color: white; border: none; padding: 0.85rem 2rem; border-radius: 0.375rem; font-weight: bold; cursor: pointer;">
                    Upraviť
                </button>
                <a href="admin.php" class="btn btn-ghost" style="background-color: #ef4444; color: white; text-decoration: none; padding: 0.85rem 2rem; border-radius: 0.375rem; font-weight: bold; text-align: center;">
                    Zrušiť
                </a>
            </div>

        </form>
    </div>
</main>

<?php include 'partials/footer-admin.php'; ?>