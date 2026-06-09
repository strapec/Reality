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

$category = new Category();
$estate = new Estate();
$agent = new Agent();
$location = new Location();

// Vytvorenie pripojenia pre SQL dopyt na zmazanie záznamov z tabuľky photos
$db = (new Database())->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $type = $_POST['type'] ?? '';

    if ($id > 0) {
        // MAZANIE KATEGÓRIE
        if ($type === 'category') {
            $category->delete($id);
        }

        // MAZANIE LOKÁCIE (Nová opravená podmienka)
        if ($type === 'location') {
            $location->delete($id);
        }

        // MAZANIE INZERÁTU S FOTKAMI
        if ($type === 'post' || $type === 'estate') {
            if ($db) {
                try {
                    // 1. KROK: Načítame cesty k fotkám z databázy skôr, než ich zmažeme
                    $stmt = $db->prepare("SELECT path FROM photos WHERE ID_estate = :id_estate");
                    $stmt->execute(['id_estate' => $id]);
                    $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    // Definujeme absolútnu cestu k priečinku 'public'
                    $uploadDir = realpath(__DIR__ . '/../../public/') . '/';

                    // 2. KROK: Prejdeme fotku po fotku a zmažeme ju z disku
                    foreach ($photos as $photo) {
                        $filePath = $uploadDir . $photo['path'];
                        
                        if (file_exists($filePath) && is_file($filePath)) {
                            unlink($filePath); // Skutočné vymazanie súboru z disku
                        }
                    }

                    // 3. KROK: Teraz už môžeme bezpečne zmazať záznamy z tabuľky photos
                    $deletePhotosStmt = $db->prepare("DELETE FROM photos WHERE ID_estate = :id_estate");
                    $deletePhotosStmt->execute(['id_estate' => $id]);

                } catch (Exception $e) {
                    // Tichý odchyt chýb
                }
            }

            // 4. KROK: Zmazanie samotného inzerátu z tabuľky estates
            $estate->delete($id);
        }

        // MAZANIE POUŽÍVATEĽA
        if ($type === 'user') {
            $agent->delete($id);
        }
    }
    header("Location: admin.php");
    exit;
}

$categories = $category->all();
$estates = $estate->all();
$agents = $agent->all();
$locations = $location->all();

// Rýchla oprava pre zoznam používateľov na spodku stránky
$users = $agents; 

include 'partials/header-admin.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1 class="greeting">Základný Panel</h1>
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px,1fr)); gap:1rem; margin-bottom:1.5rem;">
        <div class="card" style="padding:1.25rem;">
            <p style="margin:0; color:var(--text-secondary); font-size:0.875rem;">Celkom Nehnuteľností v Ponuke</p>
            <h3 style="margin:0.5rem 0 0;"><?php echo count($estates); ?></h3>
        </div>

        <div class="card" style="padding:1.25rem;">
            <p style="margin:0; color:var(--text-secondary); font-size:0.875rem;">Celkom Kategórií</p>
            <h3 style="margin:0.5rem 0 0;"><?php echo count($categories); ?></h3>
        </div>

        <div class="card" style="padding:1.25rem;">
            <p style="margin:0; color:var(--text-secondary); font-size:0.875rem;">Celkom Maklérov</p>
            <h3 style="margin:0.5rem 0 0;"><?php echo count($agents); ?></h3>
        </div>
    </div>

    <div class="card" style="margin-bottom:1.5rem;">
        <div class="card-header">
            <div>
                <h3 class="card-title">Rýchly výber</h3>
            </div>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:0.75rem; padding:0 1.5rem 1.5rem;">
            <a href="estate-post-create.php" class="btn">+ Pridať Nehnuteľnosť</a>
            <a href="category-create.php" class="btn btn-ghost">+ Pridať Kategóriu</a>
            <a href="location-create.php" class="btn btn-ghost">+ Pridať Lokalitu</a>
            <a href="user-create.php" class="btn btn-ghost">+ Pridať Makléra</a>
        </div>
    </div>

    <div class="card" id="estate-posts" style="margin-bottom:1.5rem;">
        <div class="card-header">
            <div>
                <h3 class="card-title">Nehnuteľnosti</h3>
            </div>
            <a href="estate-post-create.php" class="btn btn-ghost">+ Nová Nehnuteľnosť</a>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nadpis</th>
                        <th>Typ Ponuky</th> 
                        <th>Cena</th>
                        <th>Veľkosť pozemku</th>
                        <th>Kúpeľne</th>
                        <th>Izby</th>
                        <th>Lokalita</th>
                        <th>Kategória</th>
                        <th>Zodpovedný maklér</th>
                        <th>Status</th>
                        <th>Akcie</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($estates as $e): ?>
                        <tr>
                            <td>#<?php echo htmlspecialchars($e['ID_estate'] ?? ''); ?></td>
                            <td>
                                <div style="font-weight:600;">
                                    <?php echo htmlspecialchars($e['title'] ?? ''); ?>
                                </div>
                            </td>
                            
                            <td>
                                <?php 
                                $offerType = strtoupper(trim($e['offer_type'] ?? ''));
                                if ($offerType === 'FOR SALE'): ?>
                                    <span class="badge" style="background-color: #e44428; color: white; padding: 0.25rem 0.5rem; border-radius: 0.25rem; font-size: 0.75rem; font-weight: bold;">NA PREDAJ</span>
                                <?php elseif ($offerType === 'FOR RENT'): ?>
                                    <span class="badge" style="background-color: #226b1b; color: white; padding: 0.25rem 0.5rem; border-radius: 0.25rem; font-size: 0.75rem; font-weight: bold;">NA PRENÁJOM</span>
                                <?php endif; ?>
                            </td>

                            <td><?php echo htmlspecialchars($e['price'] ?? ''); ?>€</td>
                            <td><?php echo htmlspecialchars($e['land_area'] ?? ''); ?>m²</td>
                            <td><?php echo htmlspecialchars($e['bedrooms'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($e['bathrooms'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($e['location_name'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($e['category_name'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($e['agent_name'] ?? ''); ?></td>
                            <td>
                                <?php if (($e['status'] ?? '') === 'published'): ?>
                                    <span class="badge badge-green">Publikované</span>
                                <?php else: ?>
                                    <span class="badge badge-red">Skryté</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                                    <a href="estate-post-edit.php?id=<?php echo $e['ID_estate']; ?>" class="btn btn-ghost">Upraviť</a>

                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Naozaj vymazať?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="type" value="estate">
                                        <input type="hidden" name="id" value="<?php echo $e['ID_estate']; ?>">
                                        <button type="submit" class="btn btn-ghost" style="color:red; cursor:pointer;">Vymazať</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($estates)): ?>
                        <tr>
                            <td colspan="13" style="text-align:center;">Neboli nájdené žiadne nehnuteľnosti.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" id="categories" style="margin-bottom:1.5rem;">
        <div class="card-header">
            <div>
                <h3 class="card-title">Kategórie</h3>
            </div>
            <a href="category-create.php" class="btn btn-ghost">+ Nová Kategória</a>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Názov kategórie</th>
                        <th>Akcie</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td>#<?php echo htmlspecialchars($cat->ID_category ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($cat->name ?? ''); ?></td>
                            <td>
                                <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                                    <a href="category-edit.php?id=<?php echo $cat->ID_category; ?>" class="btn btn-ghost">Upraviť</a>

                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Naozaj vymazať?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="type" value="category">
                                        <input type="hidden" name="id" value="<?php echo $cat->ID_category; ?>">
                                        <button type="submit" class="btn btn-ghost" style="color:red; cursor:pointer;">Vymazať</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="3" style="text-align:center;">Neboli nájdené žiadne kategórie.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" id="locations" style="margin-bottom:1.5rem;">
        <div class="card-header">
            <div>
                <h3 class="card-title">Lokality</h3>
            </div>
            <a href="location-create.php" class="btn btn-ghost">+ Nová Lokalita</a>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Názov lokality</th>
                        <th>Akcie</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($locations as $loc): ?>
                        <tr>
                            <td>#<?php echo htmlspecialchars($loc->ID_location ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($loc->name ?? ''); ?></td>
                            <td>
                                <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                                    <a href="location-edit.php?id=<?php echo $loc->ID_location; ?>" class="btn btn-ghost">Upraviť</a>

                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Naozaj vymazať túto lokáciu?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="type" value="location">
                                        <input type="hidden" name="id" value="<?php echo $loc->ID_location; ?>">
                                        <button type="submit" class="btn btn-ghost" style="color:red; cursor:pointer;">Vymazať</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($locations)): ?>
                        <tr>
                            <td colspan="3" style="text-align:center;">Neboli nájdené žiadne lokality.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" id="agents" style="margin-bottom:1.5rem;">
    <div class="card-header">
        <div>
            <h3 class="card-title">Makléri</h3>
        </div>
        <a href="user-create.php" class="btn btn-ghost">+ Nový Maklér</a>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Meno</th>
                    <th>Email</th>
                    <th>Poznámka</th>
                    <th>Akcie</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                // Bezpečné zlúčenie premenných, ak by jedna z nich nebola definovaná
                $dataToRender = !empty($agents) ? $agents : ($users ?? []); 
                
                foreach ($dataToRender as $u): 
                    // Bezpečné vytiahnutie hodnôt (či je to objekt alebo pole)
                    $id = is_object($u) ? ($u->ID_agent ?? $u->id ?? $u->ID_user ?? '') : ($u['ID_agent'] ?? $u['id'] ?? $u['ID_user'] ?? '');
                    $name = is_object($u) ? ($u->name ?? '') : ($u['name'] ?? '');
                    $email = is_object($u) ? ($u->email ?? '') : ($u['email'] ?? '');
                    $note = is_object($u) ? ($u->note ?? '-') : ($u['note'] ?? '-');
                ?>
                    <tr>
                        <td>#<?php echo htmlspecialchars($id); ?></td>
                        <td><?php echo htmlspecialchars($name); ?></td>
                        <td><?php echo htmlspecialchars($email); ?></td>
                        <td><?php echo htmlspecialchars($note); ?></td>
                        <td>
                            <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                                <a href="user-edit.php?id=<?php echo $id; ?>" class="btn btn-ghost">Upraviť</a>

                                <form method="POST" style="display:inline;" onsubmit="return confirm('Naozaj vymazať makléra?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="type" value="user">
                                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                                    <button type="submit" class="btn btn-ghost" style="color:red; cursor:pointer;">Vymazať</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (empty($dataToRender)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;">Žiadni makléri neboli nájdení.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'partials/footer-admin.php'; ?>