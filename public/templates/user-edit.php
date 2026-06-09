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

// POZOR: Načítame súbor User.php, v ktorom sa nachádza trieda Agent
require_once '../../app/models/User.php'; 

// Inicializácia správnej triedy Agent
$agentModel = new Agent();

// 1. NAJSKÔR SPRACUJEME FORMULÁR (Ak používateľ klikol na tlačidlo Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? ''; // Čisté heslo, model si ho sám zahashuje
    $note     = trim($_POST['note'] ?? '');

    if ($id > 0 && $name !== '' && $email !== '') {
        // Voláme tvoju metódu presne s parametrami, ktoré vyžaduje: $id, $name, $email, $password, $note
        $agentModel->update($id, $name, $email, $password, $note);
        
        header("Location: admin.php");
        exit;
    }
}

// 2. AŽ POTOM RIEŠIME ZOBRAZENIE FORMULÁRA (Načítanie z URL cez GET)
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    Redirect::redirect('admin.php');
    exit;
}

// Vyhľadáme makléra cez tvoj model (vracia asociatívne pole FETCH_ASSOC)
$u = $agentModel->find($id);

if (!$u) {
    Redirect::redirect('admin.php');
    exit;
}

// Tvoj model vracia pole, takže bezpečne načítame hodnoty cez kľúče tvojej DB tabuľky
$u_name  = $u['name'] ?? '';
$u_email = $u['email'] ?? '';
$u_note  = $u['note'] ?? '';

include 'partials/header-admin.php';
?>

<main class="main-content">
   <div class="page-header">
      <h1 class="greeting">Upraviť Makléra</h1>
   </div>

   <div class="card">
      <div class="card-header">
         <div>
            <h3 class="card-title">Formulár na úpravu makléra</h3>
         </div>
         <span class="badge badge-red" style="background-color: #ef4444; color: white; padding: 0.25rem 0.5rem; border-radius: 0.25rem; font-size: 0.75rem; font-weight: bold;">Upraviť</span>
      </div>

      <form method="POST" style="padding:0 1.5rem 1.5rem;">
         <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px,1fr)); gap:1rem; margin-bottom:1rem;">
            <div>
               <label style="display:block; margin-bottom:0.5rem; font-weight:500;">Meno Makléra</label>
               <input
                  type="text"
                  name="name"
                  value="<?php echo htmlspecialchars($_POST['name'] ?? $u_name); ?>"
                  style="width:100%; padding:0.85rem 1rem; border:1px solid var(--border-color); border-radius:12px; background:var(--surface-color); color:var(--text-primary);"
                  required>
            </div>

            <div>
               <label style="display:block; margin-bottom:0.5rem; font-weight:500;">Email</label>
               <input
                  type="email"
                  name="email"
                  value="<?php echo htmlspecialchars($_POST['email'] ?? $u_email); ?>"
                  style="width:100%; padding:0.85rem 1rem; border:1px solid var(--border-color); border-radius:12px; background:var(--surface-color); color:var(--text-primary);"
                  required>
            </div>
         </div>

         <div style="margin-bottom:1rem;">
            <div>
               <label style="display:block; margin-bottom:0.5rem; font-weight:500;">Nové heslo</label>
               <input
                  type="password"
                  name="password"
                  placeholder="Nechať prázdne, ak sa nemení"
                  style="width:100%; padding:0.85rem 1rem; border:1px solid var(--border-color); border-radius:12px; background:var(--surface-color); color:var(--text-primary);">
            </div>
         </div>

         <div style="margin-bottom:1rem;">
            <label style="display:block; margin-bottom:0.5rem; font-weight:500;">Poznámka makléra</label>
            <textarea
               name="note"
               rows="6"
               placeholder="Zadajte krátku poznámku k maklérovi..."
               style="width:100%; padding:0.85rem 1rem; border:1px solid var(--border-color); border-radius:12px; background:var(--surface-color); color:var(--text-primary); resize:vertical;"><?php echo htmlspecialchars($_POST['note'] ?? $u_note); ?></textarea>
         </div>

         <div style="display:flex; gap:0.75rem; flex-wrap:wrap;">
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