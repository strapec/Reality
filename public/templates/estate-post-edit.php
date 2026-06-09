<?php
// 1. POISTKA PROTI DUPLICITE: Session musí začať na prvom riadku
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../app/core/App.php';
App::init();

// Kontrola prihlásenia - ak nie je prihlásený, smer login
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    $redirect = new Redirect('login.php');
    $redirect->redirect();
}

$estateModel   = class_exists('Estate') ? new Estate() : null;
$categoryModel = class_exists('Category') ? new Category() : null;
$agentModel    = class_exists('Agent') ? new Agent() : null;

$db = null;
try {
    $db = (new Database())->getConnection();
} catch (Exception $e) {}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    $redirect = new Redirect('admin.php');
    $redirect->redirect();
}

// 1. Spracovanie akcie: Mazanie samostatnej fotky cez POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_single_photo') {
    $photoId = isset($_POST['photo_id']) ? (int)$_POST['photo_id'] : 0;
    if ($photoId > 0 && $db) {
        try {
            $stmtP = $db->prepare("SELECT path, is_main FROM photos WHERE ID_photo = :id_photo");
            $stmtP->execute(['id_photo' => $photoId]);
            $photoData = $stmtP->fetch(PDO::FETCH_ASSOC);

            if ($photoData) {
                $uploadDir = realpath(__DIR__ . '/../../public/') . '/';
                $filePath = $uploadDir . $photoData['path'];
                if (file_exists($filePath) && is_file($filePath)) {
                    unlink($filePath);
                }

                $stmtDel = $db->prepare("DELETE FROM photos WHERE ID_photo = :id_photo");
                $stmtDel->execute(['id_photo' => $photoId]);

                if ($photoData['is_main'] == 1) {
                    $stmtBackup = $db->prepare("UPDATE photos SET is_main = 1 WHERE ID_estate = :id_estate LIMIT 1");
                    $stmtBackup->execute(['id_estate' => $id]);
                }
            }
        } catch (Exception $e) {}
    }
    
    $redirect = new Redirect($_SERVER['PHP_SELF'] . "?id=" . $id);
    $redirect->redirect();
}

// 2. Načítanie existujúcich dát inzerátu (Bezpečne priamo cez PDO)
$singlePost = null;
if ($db) {
    try {
        $stmtEstate = $db->prepare("SELECT * FROM estates WHERE ID_estate = :id");
        $stmtEstate->execute(['id' => $id]);
        $singlePost = $stmtEstate->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}
}

if (!$singlePost) {
    $redirect = new Redirect('admin.php');
    $redirect->redirect();
}

// Načítanie dát pre selecty
$categories = ($categoryModel && method_exists($categoryModel, 'all')) ? $categoryModel->all() : [];
$agents     = ($agentModel && method_exists($agentModel, 'all')) ? $agentModel->all() : [];
$locations  = [];
$existingPhotos = [];

if ($db) {
    try {
        $locations = $db->query("SELECT * FROM locations ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
        
        $stmtPhotos = $db->prepare("SELECT * FROM photos WHERE ID_estate = :id_estate ORDER BY ID_photo ASC");
        $stmtPhotos->execute(['id_estate' => $id]);
        $existingPhotos = $stmtPhotos->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}
}

// 3. Spracovanie hlavného odoslania formulára (UPDATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    $title       = trim($_POST['title'] ?? '');
    $text        = trim($_POST['text'] ?? ''); 
    $status      = $_POST['status'] ?? 'draft'; 
    $offer_type  = $_POST['offer_type'] ?? 'FOR SALE'; 
    $price       = floatval($_POST['price'] ?? 0);
    $land_area   = intval($_POST['land_area'] ?? 0);
    $bedrooms    = intval($_POST['bedrooms'] ?? 0);
    $bathrooms   = intval($_POST['bathrooms'] ?? 0);
    $id_location = intval($_POST['ID_location'] ?? 0);
    $id_category = intval($_POST['ID_category'] ?? 0);
    $id_agent    = intval($_POST['ID_agent'] ?? 0);
    $mainPhotoId = isset($_POST['main_photo']) ? (int)$_POST['main_photo'] : 0;

    if ($title && $text && $price > 0) {
        if ($db) {
            try {
                $stmtUpdate = $db->prepare("UPDATE estates SET 
                    title = :title, text = :text, status = :status, offer_type = :offer_type, price = :price, 
                    land_area = :land_area, bedrooms = :bedrooms, bathrooms = :bathrooms, 
                    ID_location = :id_location, ID_category = :id_category, ID_agent = :id_agent 
                    WHERE ID_estate = :id");
                
                $stmtUpdate->execute([
                    'title'       => $title,
                    'text'        => $text,
                    'status'      => $status,
                    'offer_type'  => $offer_type, 
                    'price'       => $price,
                    'land_area'   => $land_area,
                    'bedrooms'    => $bedrooms,
                    'bathrooms'   => $bathrooms,
                    'id_location' => $id_location,
                    'id_category' => $id_category,
                    'id_agent'    => $id_agent,
                    'id'          => $id
                ]);
            } catch (Exception $e) {}
        }

        if ($mainPhotoId > 0 && $db) {
            try {
                $stmtReset = $db->prepare("UPDATE photos SET is_main = 0 WHERE ID_estate = :id_estate");
                $stmtReset->execute(['id_estate' => $id]);

                $stmtSetMain = $db->prepare("UPDATE photos SET is_main = 1 WHERE ID_photo = :id_photo");
                $stmtSetMain->execute(['id_photo' => $mainPhotoId]);
            } catch (Exception $e) {}
        }

        if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
            $uploadDir = realpath(__DIR__ . '/../../public') . '/uploads/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

            $hasMain = false;
            if ($db) {
                $stmtCheck = $db->prepare("SELECT COUNT(*) FROM photos WHERE ID_estate = :id_estate AND is_main = 1");
                $stmtCheck->execute(['id_estate' => $id]);
                $hasMain = ($stmtCheck->fetchColumn() > 0);
            }

            foreach ($_FILES['images']['name'] as $key => $originalName) {
                if ($_FILES['images']['error'][$key] === 0) {
                    $tmpName = $_FILES['images']['tmp_name'][$key];
                    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

                    if (in_array($extension, $allowedExtensions)) {
                        $imageName = 'estate_' . time() . '_' . uniqid() . '.' . $extension;
                        $finalPath = $uploadDir . $imageName;

                        if (move_uploaded_file($tmpName, $finalPath)) {
                            $dbPath = 'uploads/' . $imageName;
                            $isMainValue = (!$hasMain) ? 1 : 0;
                            $hasMain = true;

                            try {
                                $stmtPhoto = $db->prepare("INSERT INTO photos (path, ID_estate, is_main) VALUES (:path, :id_estate, :is_main)");
                                $stmtPhoto->execute([
                                    'path'      => $dbPath,
                                    'id_estate' => $id,
                                    'is_main'   => $isMainValue
                                ]);
                            } catch (PDOException $eDb) {}
                        }
                    }
                }
            }
        }

        $redirect = new Redirect('admin.php');
        $redirect->redirect();
    }
}

// 2. KONTROLA DUPLICITY: Ak ti lišta stále svieti 2x, vymaž tento riadok nižšie
include 'partials/header-admin.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1 class="greeting">Upraviť inzerát nehnuteľnosti</h1>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Formulár na úpravu inzerátu</h3>
            </div>
            <span class="badge badge-red">Upraviť</span>
        </div>

        <form method="POST" enctype="multipart/form-data" style="padding:0 1.5rem 1.5rem;">

            <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">

            <div style="margin-bottom:1rem;">
                <label>Názov Nehnuteľnosti</label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($singlePost['title'] ?? ''); ?>" required style="width:100%; padding:0.85rem 1rem;">
            </div>

            <div style="margin-bottom:1rem;">
                <label>Popis Nehnuteľnosti</label>
                <textarea name="text" rows="6" required style="width:100%; padding:0.85rem 1rem;"><?php echo htmlspecialchars($singlePost['text'] ?? ''); ?></textarea>
            </div>

            <div style="margin-bottom:1.5rem; padding:1rem; border:1px solid #eee; border-radius:6px; background:#fcfcfc;">
                <label style="font-weight: bold; display: block; margin-bottom: 0.75rem;">Aktuálne nahrané fotografie</label>
                
                <?php if (!empty($existingPhotos)): ?>
                    <div style="display: flex; flex-wrap: wrap; gap: 1.5rem;">
                        <?php foreach ($existingPhotos as $photo): ?>
                            <div style="width: 140px; text-align: center; border: 1px solid #ddd; padding: 0.5rem; border-radius: 6px; background: #fff; position: relative;">
                                
                                <img src="../uploads/<?php echo htmlspecialchars(basename($photo['path'])); ?>" style="width: 100%; height: 100px; object-fit: cover; border-radius: 4px; margin-bottom: 0.5rem;">
                                
                                <label style="display: block; font-size: 12px; cursor: pointer; margin-bottom: 0.5rem;">
                                    <input type="radio" name="main_photo" value="<?php echo $photo['ID_photo']; ?>" <?php echo ($photo['is_main'] == 1) ? 'checked' : ''; ?>>
                                    Náhľadová
                                </label>

                                <button type="button" onclick="deletePhoto(<?php echo $photo['ID_photo']; ?>)" style="background: #ef4444; color: white; border: none; padding: 2px 8px; font-size: 11px; border-radius: 4px; cursor: pointer; width: 100%;">
                                    Zmazať fotku
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="color: #777; font-size: 14px; margin: 0;">Inzerát zatiaľ nemá žiadne fotografie.</p>
                <?php endif; ?>
            </div>

            <div style="margin-bottom:1rem;">
                <label style="font-weight: bold; display: block; margin-bottom: 0.5rem;">Pridať nové fotografie</label>
                <input type="file" id="image-input" name="images[]" multiple accept=".jpg,.jpeg,.png,.webp" style="width:100%; padding:0.85rem 1rem; border: 1px dashed #ccc; background: #fafafa; border-radius: 4px;">
                <div id="preview-container" style="display: flex; flex-wrap: wrap; gap: 1rem; margin-top: 1rem;"></div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:1rem; margin-bottom:1rem;">
                <div>
                    <label>Cena (€)</label>
                    <input type="number" step="0.01" name="price" value="<?php echo htmlspecialchars($singlePost['price'] ?? 0); ?>" required style="width:100%; padding:0.85rem 1rem;">
                </div>
                <div>
                    <label>Rozloha (m²)</label>
                    <input type="number" name="land_area" value="<?php echo htmlspecialchars($singlePost['land_area'] ?? 0); ?>" required style="width:100%; padding:0.85rem 1rem;">
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:1rem; margin-bottom:1rem;">
                <div>
                    <label>Počet izieb</label>
                    <input type="number" name="bedrooms" value="<?php echo htmlspecialchars($singlePost['bedrooms'] ?? 0); ?>" required style="width:100%; padding:0.85rem 1rem;">
                </div>
                <div>
                    <label>Počet kúpeľní</label>
                    <input type="number" name="bathrooms" value="<?php echo htmlspecialchars($singlePost['bathrooms'] ?? 0); ?>" required style="width:100%; padding:0.85rem 1rem;">
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:1rem; margin-bottom:1rem;">
                <div>
                    <label>Kategória</label>
                    <select name="ID_category" required style="width:100%; padding:0.85rem 1rem;">
                        <option value="">Vyber kategóriu</option>
                        <?php foreach ($categories as $cat): 
                            $c_id = is_object($cat) ? ($cat->id ?? $cat->ID_category ?? 0) : ($cat['ID_category'] ?? $cat['id'] ?? 0);
                            $c_name = is_object($cat) ? ($cat->name ?? '') : ($cat['name'] ?? '');
                            $selected = ($c_id == ($singlePost['ID_category'] ?? 0)) ? 'selected' : '';
                        ?>
                            <option value="<?php echo $c_id; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($c_name); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label>Lokalita</label>
                    <select name="ID_location" required style="width:100%; padding:0.85rem 1rem;">
                        <option value="">Vyber lokalitu</option>
                        <?php foreach ($locations as $loc): 
                            $selected = ($loc['ID_location'] == ($singlePost['ID_location'] ?? 0)) ? 'selected' : '';
                        ?>
                            <option value="<?php echo $loc['ID_location']; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($loc['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label>Zodpovedný maklér</label>
                    <select name="ID_agent" required style="width:100%; padding:0.85rem 1rem;">
                        <option value="">Vyber makléra</option>
                        <?php foreach ($agents as $agent): 
                            $a_id = is_object($agent) ? ($agent->id ?? $agent->ID_user ?? 0) : ($agent['ID_user'] ?? $agent['id'] ?? 0);
                            $a_name = is_object($agent) ? ($agent->name ?? '') : ($agent['name'] ?? '');
                            $selected = ($a_id == ($singlePost['ID_agent'] ?? 0)) ? 'selected' : '';
                        ?>
                            <option value="<?php echo $a_id; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($a_name); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:1rem; margin-bottom:2rem;">
                <div>
                    <label>Typ ponuky</label>
                    <select name="offer_type" style="width:100%; padding:0.85rem 1rem;">
                        <option value="FOR SALE" <?php echo (($singlePost['offer_type'] ?? '') === 'FOR SALE') ? 'selected' : ''; ?>>Na predaj</option>
                        <option value="FOR RENT" <?php echo (($singlePost['offer_type'] ?? '') === 'FOR RENT') ? 'selected' : ''; ?>>Na prenájom</option>
                    </select>
                </div>

                <div>
                    <label>Status</label>
                    <select name="status" style="width:100%; padding:0.85rem 1rem;">
                        <option value="draft" <?php echo (($singlePost['status'] ?? '') === 'draft') ? 'selected' : ''; ?>>Skrytý</option>
                        <option value="published" <?php echo (($singlePost['status'] ?? '') === 'published') ? 'selected' : ''; ?>>Publikovaný</option>
                    </select>
                </div>
            </div>

            <div style="display:flex; gap:1rem; padding-top:1rem; border-top:1px solid #eee;">
                <button type="submit" style="background-color: #22c55e; color: white; border: none; padding: 0.85rem 2rem; border-radius: 0.375rem; font-weight: bold; cursor: pointer;">
                    Upraviť
                </button>
                <a href="admin.php" style="background-color: #ef4444; color: white; text-decoration: none; padding: 0.85rem 2rem; border-radius: 0.375rem; font-weight: bold; text-align: center;">
                    Zrušiť
                </a>
            </div>

        </form>
    </div>
</main>

<form id="delete-photo-form" method="POST" style="display:none;">
    <input type="hidden" name="action" value="delete_single_photo">
    <input type="hidden" name="photo_id" id="delete-photo-id" value="">
</form>

<script>
function deletePhoto(photoId) {
    if (confirm('Naozaj chcete vymazať túto fotografiu zo serveru aj z inzerátu?')) {
        document.getElementById('delete-photo-id').value = photoId;
        document.getElementById('delete-photo-form').submit();
    }
}

document.getElementById('image-input').addEventListener('change', function(event) {
    const container = document.getElementById('preview-container');
    container.innerHTML = ''; 
    const files = event.target.files;
    
    for (let i = 0; i < files.length; i++) {
        const file = files[i];
        if (file.type.match('image.*')) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const wrapper = document.createElement('div');
                wrapper.style.width = '100px';
                wrapper.style.height = '100px';
                wrapper.style.borderRadius = '6px';
                wrapper.style.overflow = 'hidden';
                wrapper.style.border = '1px solid #22c55e'; 

                const img = document.createElement('img');
                img.src = e.target.result;
                img.style.width = '100%';
                img.style.height = '100%';
                img.style.objectFit = 'cover';
                
                wrapper.appendChild(img);
                container.appendChild(wrapper);
            };
            reader.readAsDataURL(file);
        }
    }
});
</script>

<?php include 'partials/footer-admin.php'; ?>