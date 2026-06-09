<?php
require_once '../../app/core/App.php';
App::init();

// Spustenie session, ak ešte nebeží
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kontrola, či je používateľ prihlásený
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    // Ak nie je prihlásený, vytvoríme Redirect a pošleme ho na login
    $redirect = new Redirect('login.php');
    $redirect->redirect();
}

// Načítame súbor User.php, v ktorom sa nachádza trieda Agent
require_once '../../app/models/User.php'; 

$agentModel = new Agent();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $note     = trim($_POST['note'] ?? '');

    if ($name !== '' && $email !== '' && $password !== '') {
        $agentModel->create($name, $email, $password, $note);
        
        // OPRAVA: Adresu posielame do konštruktora a potom len zavoláme metódu
        $redirect = new Redirect('admin.php');
        $redirect->redirect();
    }
}

include 'partials/header-admin.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1 class="greeting">Vytvoriť Makléra</h1>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Formulár na vytvorenie nového Makléra</h3>
            </div>
            <span class="badge badge-green" style="background-color: #22c55e; color: white; padding: 0.25rem 0.5rem; border-radius: 0.25rem; font-size: 0.75rem; font-weight: bold;">Vytvoriť</span>
        </div>

        <form method="POST" style="padding:0 1.5rem 1.5rem;">
            
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px,1fr)); gap:1rem; margin-bottom:1rem;">
                <div>
                    <label style="display:block; margin-bottom:0.5rem; font-weight:500;">Meno Makléra</label>
                    <input
                        type="text"
                        name="name"
                        value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                        placeholder="Napr. Andrej Bičan"
                        style="width:100%; padding:0.85rem 1rem; border:1px solid var(--border-color); border-radius:12px; background:var(--surface-color); color:var(--text-primary);"
                        required>
                </div>

                <div>
                    <label style="display:block; margin-bottom:0.5rem; font-weight:500;">Email</label>
                    <input
                        type="email"
                        name="email"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                        placeholder="napr. jenny.matt@example.com"
                        style="width:100%; padding:0.85rem 1rem; border:1px solid var(--border-color); border-radius:12px; background:var(--surface-color); color:var(--text-primary);"
                        required>
                </div>
            </div>

            <div style="margin-bottom:1rem;">
                <label style="display:block; margin-bottom:0.5rem; font-weight:500;">Heslo</label>
                <input
                    type="password"
                    name="password"
                    placeholder="********"
                    style="width:100%; padding:0.85rem 1rem; border:1px solid var(--border-color); border-radius:12px; background:var(--surface-color); color:var(--text-primary);"
                    required>
            </div>

            <div style="margin-bottom:1rem;">
                <label style="display:block; margin-bottom:0.5rem; font-weight:500;">Poznámka Makléra</label>
                <textarea
                    name="note"
                    rows="6"
                    placeholder="Krátky popis alebo interná poznámka k maklérovi..."
                    style="width:100%; padding:0.85rem 1rem; border:1px solid var(--border-color); border-radius:12px; background:var(--surface-color); color:var(--text-primary); resize:vertical;"><?php echo htmlspecialchars($_POST['note'] ?? ''); ?></textarea>
            </div>

            <div style="display:flex; gap:0.75rem; flex-wrap:wrap;">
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