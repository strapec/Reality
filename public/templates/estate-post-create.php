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

$categories = ($categoryModel && method_exists($categoryModel, 'all')) ? $categoryModel->all() : [];
$agents     = ($agentModel && method_exists($agentModel, 'all')) ? $agentModel->all() : [];
$locations  = [];

if ($db) {
    try {
        $locations = $db->query("SELECT * FROM locations ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

    if ($title && $text && $price > 0 && $estateModel) {
        
        $success = $estateModel->create(
            $title, $text, $status, $price, $land_area, $bedrooms, $bathrooms, $id_location, $id_category, $id_agent
        );

        if ($success) {
            $lastEstateId = $db->lastInsertId();

            if (!$lastEstateId || $lastEstateId == 0) {
                try {
                    $stmtId = $db->query("SELECT MAX(ID_estate) AS last_id FROM estates");
                    $rowId = $stmtId->fetch(PDO::FETCH_ASSOC);
                    $lastEstateId = $rowId['last_id'] ?? null;
                } catch (PDOException $eId) { }
            }

            if ($lastEstateId && $db) {
                try {
                    $stmtOfferType = $db->prepare("UPDATE estates SET offer_type = :offer_type WHERE ID_estate = :id");
                    $stmtOfferType->execute([
                        'offer_type' => $offer_type,
                        'id'         => $lastEstateId
                    ]);
                } catch (Exception $eOffer) {}
            }

            if ($lastEstateId && isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
                $uploadDir = realpath(__DIR__ . '/../../public') . '/uploads/';

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                $imgCounter = 1;

                foreach ($_FILES['images']['name'] as $key => $originalName) {
                    if ($_FILES['images']['error'][$key] === 0) {
                        
                        $tmpName = $_FILES['images']['tmp_name'][$key];
                        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

                        if (in_array($extension, $allowedExtensions)) {
                            $imageName = 'estate_' . time() . '_' . uniqid() . '.' . $extension;
                            $finalPath = $uploadDir . $imageName;

                            if (move_uploaded_file($tmpName, $finalPath)) {
                                $dbPath = 'uploads/' . $imageName;
                                $isMainValue = ($imgCounter === 1) ? 1 : 0;

                                try {
                                    $stmtPhoto = $db->prepare("INSERT INTO photos (path, ID_estate, is_main) VALUES (:path, :id_estate, :is_main)");
                                    $stmtPhoto->execute([
                                        'path'      => $dbPath,
                                        'id_estate' => $lastEstateId,
                                        'is_main'   => $isMainValue
                                    ]);
                                    
                                    $imgCounter++;
                                } catch (PDOException $eDb) {}
                            }
                        }
                    }
                }
            }

            // OPRAVA: Presmerovanie cez tvoj overený Redirect model
            $redirect = new Redirect('admin.php');
            $redirect->redirect();
        }
    }
}

// 2. KONTROLA DUPLICITY: Ak ti lišta stále svieti 2x, vymaž tento riadok nižšie, 
// pretože header už automaticky načítava tvoj App::init();
include 'partials/header-admin.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1 class="greeting">Vytvoriť inzerát nehnuteľnosti</h1>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Formulár na vytvorenie nového inzerátu</h3>
            </div>
            <span class="badge badge-green">Create</span>
        </div>

        <form method="POST" enctype="multipart/form-data" style="padding:0 1.5rem 1.5rem;">

            <div style="margin-bottom:1rem;">
                <label>Názov nehnuteľnosti</label>
                <input type="text" name="title" placeholder="Zadaj názov nehnuteľnosti" required style="width:100%; padding:0.85rem 1rem;">
            </div>

            <div style="margin-bottom:1rem;">
                <label>Popis nehnuteľnosti</label>
                <textarea name="text" rows="6" placeholder="Podrobný popis nehnuteľnosti." required style="width:100%; padding:0.85rem 1rem;"></textarea>
            </div>

            <div style="margin-bottom:1rem;">
                <label style="font-weight: bold; display: block; margin-bottom: 0.5rem;">Fotografie (Prvá vybraná fotka bude automaticky náhľadová)</label>
                <input type="file" id="image-input" name="images[]" multiple accept=".jpg,.jpeg,.png,.webp" style="width:100%; padding:0.85rem 1rem; border: 1px dashed #ccc; background: #fafafa; border-radius: 4px;">
                
                <div id="preview-container" style="display: flex; flex-wrap: wrap; gap: 1rem; margin-top: 1rem;"></div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:1rem; margin-bottom:1rem;">
                <div>
                    <label>Cena (€)</label>
                    <input type="number" step="0.01" name="price" required style="width:100%; padding:0.85rem 1rem;">
                </div>
                <div>
                    <label>Výmera (m²)</label>
                    <input type="number" name="land_area" required style="width:100%; padding:0.85rem 1rem;">
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:1rem; margin-bottom:1rem;">
                <div>
                    <label>Počet izieb</label>
                    <input type="number" name="bedrooms" value="0" required style="width:100%; padding:0.85rem 1rem;">
                </div>
                <div>
                    <label>Počet kúpeľní</label>
                    <input type="number" name="bathrooms" value="0" required style="width:100%; padding:0.85rem 1rem;">
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:1rem; margin-bottom:1rem;">
                <div>
                    <label>Kategória</label>
                    <select name="ID_category" required style="width:100%; padding:0.85rem 1rem;">
                        <option value="">Vyber Kategóriu</option>
                        <?php foreach ($categories as $cat): 
                            $c_id = is_object($cat) ? ($cat->id ?? $cat->ID_category ?? 0) : ($cat['ID_category'] ?? $cat['id'] ?? 0);
                            $c_name = is_object($cat) ? ($cat->name ?? '') : ($cat['name'] ?? '');
                        ?>
                            <option value="<?php echo $c_id; ?>"><?php echo htmlspecialchars($c_name); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label>Lokalita</label>
                    <select name="ID_location" required style="width:100%; padding:0.85rem 1rem;">
                        <option value="">Vyber Lokalitu</option>
                        <?php foreach ($locations as $loc): ?>
                            <option value="<?php echo $loc['ID_location']; ?>"><?php echo htmlspecialchars($loc['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label>Zodpovedný Maklér</label>
                    <select name="ID_agent" required style="width:100%; padding:0.85rem 1rem;">
                        <option value="">Vyber Makléra</option>
                        <?php foreach ($agents as $agent): 
                            $a_id = is_object($agent) ? ($agent->id ?? $agent->ID_user ?? 0) : ($agent['ID_user'] ?? $agent['id'] ?? 0);
                            $a_name = is_object($agent) ? ($agent->name ?? '') : ($agent['name'] ?? '');
                        ?>
                            <option value="<?php echo $a_id; ?>"><?php echo htmlspecialchars($a_name); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:1rem; margin-bottom:2rem;">
                <div>
                    <label>Typ ponuky</label>
                    <select name="offer_type" style="width:100%; padding:0.85rem 1rem;">
                        <option value="FOR SALE" selected>Na predaj</option>
                        <option value="FOR RENT">Na prenájom</option>
                    </select>
                </div>

                <div>
                    <label>Status</label>
                    <select name="status" style="width:100%; padding:0.85rem 1rem;">
                        <option value="published">Zverejnený</option>
                        <option value="draft">Skrytý (Koncept)</option>
                    </select>
                </div>
            </div>

            <div style="display:flex; gap:1rem; padding-top:1rem; border-top:1px solid #eee;">
                <button type="submit" style="background-color: #22c55e; color: white; border: none; padding: 0.85rem 2rem; border-radius: 0.375rem; font-weight: bold; cursor: pointer;">
                    Uložiť
                </button>
                <a href="admin.php" style="background-color: #ef4444; color: white; text-decoration: none; padding: 0.85rem 2rem; border-radius: 0.375rem; font-weight: bold; text-align: center;">
                    Zrušiť
                </a>
            </div>

        </form>
    </div>
</main>

<script>
// Pôvodný JavaScript na náhľad fotiek zostáva plne funkčný...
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
                wrapper.style.position = 'relative';
                wrapper.style.width = '120px';
                wrapper.style.height = '120px';
                wrapper.style.borderRadius = '6px';
                wrapper.style.overflow = 'hidden';
                wrapper.style.boxShadow = '0 2px 5px rgba(0,0,0,0.15)';
                wrapper.style.border = (i === 0) ? '3px solid #22c55e' : '1px solid #ddd'; 

                const img = document.createElement('img');
                img.src = e.target.result;
                img.style.width = '100%';
                img.style.height = '100%';
                img.style.objectFit = 'cover';
                
                wrapper.appendChild(img);

                if (i === 0) {
                    const badge = document.createElement('span');
                    badge.innerText = 'Hlavná';
                    badge.style.position = 'absolute';
                    badge.style.bottom = '0';
                    badge.style.left = '0';
                    badge.style.right = '0';
                    badge.style.background = '#22c55e';
                    badge.style.color = '#fff';
                    badge.style.fontSize = '10px';
                    badge.style.textAlign = 'center';
                    badge.style.fontWeight = 'bold';
                    badge.style.padding = '2px 0';
                    wrapper.appendChild(badge);
                }

                container.appendChild(wrapper);
            };
            
            reader.readAsDataURL(file);
        }
    }
});
</script>

<?php include 'partials/footer-admin.php'; ?>