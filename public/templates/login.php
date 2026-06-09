<?php
// 1. Session musí začať na úplnom začiatku, skôr než sa odošle akékoľvek HTML
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../app/core/App.php';
App::init();

// Ak už maklér prihlásený je, netreba ho držať na logine, rovno ho pustíme do adminu
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    $redirect = new Redirect('admin.php');
    $redirect->redirect();
}

$errorMessage = '';

// 2. Spracovanie odoslaného formulára
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email !== '' && $password !== '') {
        // Načítame model Agent
        require_once '../../app/models/User.php';
        $agentModel = new Agent();

        // Potrebujeme nájsť makléra podľa emailu.
        // Keďže tvoj model zatiaľ nemá metódu findByEmail, dopyt vytvoríme priamo cez DB v modeli alebo tu pomocou PDO.
        // Najčistejšie je vytiahnuť si pripojenie z Database (rovnako ako to robíš v modeli)
        $database = new Database();
        $db = $database->getConnection();

        try {
            $stmt = $db->prepare("SELECT * FROM agents WHERE email = :email LIMIT 1");
            $stmt->execute(['email' => $email]);
            $agent = $stmt->fetch(PDO::FETCH_ASSOC);

            // 3. Kontrola: Ak maklér existuje, overíme zahashované heslo
            if ($agent && password_verify($password, $agent['password'])) {
                // Bezpečnostné opatrenie proti Session Fixation
                session_regenerate_id(true);

                // Zapíšeme potrebné údaje do Session
                $_SESSION['logged_in'] = true;
                $_SESSION['user_id']   = $agent['ID_user'];
                $_SESSION['user_name'] = $agent['name'];

                // Presmerovanie do administrácie
                $redirect = new Redirect('admin.php');
                $redirect->redirect();
            } else {
                $errorMessage = 'Nesprávny email alebo heslo.';
            }
        } catch (Exception $e) {
            $errorMessage = 'Nastala chyba pri prihlasovaní.';
        }
    } else {
        $errorMessage = 'Prosím, vyplňte všetky polia.';
    }
}
?>
<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - DayNight Admin</title>
    <script>if(localStorage.getItem("daynight-theme")==="carbon"){document.documentElement.classList.add("carbon");}</script>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <div class="login-theme-toggle">
        <div class="theme-toggle">
            <button class="theme-btn theme-btn-snow active" onclick="setTheme('snow')" title="Snow Edition">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="5"/>
                    <line x1="12" y1="1" x2="12" y2="3"/>
                    <line x1="12" y1="21" x2="12" y2="23"/>
                    <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/>
                    <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
                    <line x1="1" y1="12" x2="3" y2="12"/>
                    <line x1="21" y1="12" x2="23" y2="12"/>
                    <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/>
                    <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
                </svg>
            </button>
            <button class="theme-btn theme-btn-carbon" onclick="setTheme('carbon')" title="Carbon Edition">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                </svg>
            </button>
        </div>
    </div>

    <div class="login-page">
        <div class="login-container">
            <div class="login-card">
                <div class="login-header">
                    <div class="login-logo">
                        <div class="logo-icon">
                            <svg viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                            </svg>
                        </div>
                        <span>DayNight</span>
                    </div>
                    <h1 class="login-title">Vitajte späť</h1>
                    <p class="login-subtitle">Prihláste sa do svojho účtu pre pokračovanie</p>
                </div>

                <?php if ($errorMessage !== ''): ?>
                    <div style="background-color: #fee2e2; color: #ef4444; padding: 0.85rem 1rem; border-radius: 12px; margin-bottom: 1rem; font-size: 0.875rem; text-align: center; border: 1px solid #fca5a5;">
                        <?php echo htmlspecialchars($errorMessage); ?>
                    </div>
                <?php endif; ?>

                <form class="login-form" method="POST">
                    <div class="form-group">
                        <label class="form-label">E-mailová adresa</label>
                        <input type="email" name="email" class="form-input" placeholder="you@example.com" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <label class="form-label" style="margin-bottom: 0;">Heslo</label>
                        </div>
                        <input type="password" name="password" class="form-input" placeholder="Zadajte svoje heslo" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        Prihlásiť sa
                    </button>
                </form>
            </div>

            <p style="text-align: center; margin-top: 1.5rem; font-size: 0.8125rem; color: var(--text-secondary);">
                &copy; 2026 DayNight Admin. Designed by <a href="https://www.templatemo.com" target="_blank" rel="nofollow" style="color: var(--accent);">TemplateMo</a>
            </p>
        </div>
    </div>

    <script src="../assets/js/admin.js"></script>
</body>
</html>