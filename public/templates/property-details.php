<?php 
include_once 'partials/header.php';

// Načítanie modelov
require_once '../../app/models/Post.php';

$estateModel = new Estate();

// 1. Chytíme ID z URL adresy
$estateId = $_GET['id'] ?? 0;

// 2. Vytiahneme detaily nehnuteľnosti a jej fotky
$estate = $estateModel->findPublished($estateId);
$photos = $estateModel->getEstatePhotos($estateId); // voláme našu novú metódu pre fotky

// Mapovanie premenných z DB
$title       = $estate['title'] ?? 'Bez názvu';
$price       = $estate['price'] ?? 0;
$beds        = $estate['bedrooms'] ?? 0;
$baths       = $estate['bathrooms'] ?? 0;
$sqft        = $estate['land_area'] ?? 0;
$location    = $estate['location_name'] ?? 'Neznáma lokalita';
$category    = $estate['category_name'] ?? 'Neznáma kategória';
$description = $estate['text'] ?? 'Bez popisu.';
$type        = $estate['offer_type'] ?? 'Sale';
$year_built  = $estate['year_built'] ?? 'Nezadané';

// Výpočet ceny za m²
$price_per_sqm = ($sqft > 0) ? round($price / $sqft) : 0;

// Informácie o agentovi / maklérovi
$agent_name  = $estate['agent_name'] ?? 'Náš agent';
$agent_email = $estate['agent_email'] ?? 'info@reality.sk';
$agent_phone = $estate['phone'] ?? '+421 900 000 000';

if (strtolower($type) === 'rent' || strtolower($type) === 'for rent') {
    $badgeText = 'Na prenájom';
    $badgeClass = 'bg-success';
} else {
    $badgeText = 'Na predaj';
    $badgeClass = 'bg-danger';
}

// Určenie prvej (hlavnej) fotky pre úvodné pozadie inner-page-cover
$mainBackground = "images/hero_bg_2.jpg"; 
if (!empty($photos)) {
    $mainBackground = "../" . htmlspecialchars($photos[0]['path']);
}
?>

    <div class="site-blocks-cover inner-page-cover overlay" style="background-image: url('<?php echo $mainBackground; ?>');" data-aos="fade" data-stellar-background-ratio="0.5">
      <div class="container">
        <div class="row align-items-center justify-content-center text-center">
          <div class="col-md-10">
            <span class="d-inline-block text-white px-3 mb-3 property-offer-type rounded <?php echo $badgeClass; ?>">
                <?php echo $badgeText; ?> - <?php echo htmlspecialchars($category); ?>
            </span>
            <h1 class="mb-2"><?php echo htmlspecialchars($title); ?></h1>
            <p class="mb-5"><strong class="h2 text-success font-weight-bold"><?php echo number_format($price, 0, ',', ' '); ?> €</strong></p>
          </div>
        </div>
      </div>
    </div>

    <div class="site-section site-section-sm">
      <div class="container">
        <div class="row">
          <div class="col-lg-8">
            
            <div>
              <div class="slide-one-item home-slider owl-carousel">
                <?php if (!empty($photos)): ?>
                    <?php foreach ($photos as $photo): ?>
                        <div><img src="../<?php echo htmlspecialchars($photo['path']); ?>" alt="Fotka" class="img-fluid"></div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div><img src="images/hero_bg_1.jpg" alt="Záložný obrázok" class="img-fluid"></div>
                <?php endif; ?>
              </div>
            </div>
            
            <div class="bg-white property-body border-bottom border-left border-right p-4">
              <div class="row mb-5 align-items-center">
                <div class="col-md-6">
                  <strong class="text-success h1 mb-0"><?php echo number_format($price, 0, ',', ' '); ?> €</strong>
                </div>
                <div class="col-md-6">
                  <ul class="property-specs-wrap mb-3 mb-lg-0 float-lg-right">
                    <li>
                      <span class="property-specs">Izby</span>
                      <span class="property-specs-number"><?php echo (int)$beds; ?></span>
                    </li>
                    <li>
                      <span class="property-specs">Kúpeľne</span>
                      <span class="property-specs-number"><?php echo (int)$baths; ?></span>
                    </li>
                    <li>
                      <span class="property-specs">Rozloha</span>
                      <span class="property-specs-number"><?php echo number_format($sqft, 0, ',', ' '); ?> m²</span>
                    </li>
                  </ul>
                </div>
              </div>
              
              <div class="row mb-5">
                <div class="col-md-6 col-lg-4 text-center border-bottom border-top py-3">
                  <span class="d-inline-block text-black mb-0 caption-text">Typ Nehnuteľnosti</span>
                  <strong class="d-block"><?php echo htmlspecialchars($category); ?></strong>
                </div>
                <div class="col-md-6 col-lg-4 text-center border-bottom border-top py-3">
                  <span class="d-inline-block text-black mb-0 caption-text">Lokalita</span>
                  <strong class="d-block"><?php echo htmlspecialchars($location); ?></strong>
                </div>
                <div class="col-md-6 col-lg-4 text-center border-bottom border-top py-3">
                  <span class="d-inline-block text-black mb-0 caption-text">Cena za m²</span>
                  <strong class="d-block"><?php echo number_format($price_per_sqm, 0, ',', ' '); ?> € / m²</strong>
                </div>
              </div>
              
              <h2 class="h4 text-black">Popis nehnuteľnosti</h2>
              <p><?php echo nl2br(htmlspecialchars($description)); ?></p>

              <div class="row no-gutters mt-5">
                <div class="col-12">
                  <h2 class="h4 text-black mb-3">Galéria</h2>
                </div>
                <?php if (!empty($photos)): ?>
                    <?php foreach ($photos as $photo): ?>
                        <div class="col-sm-6 col-md-4 col-lg-3">
                          <a href="../<?php echo htmlspecialchars($photo['path']); ?>" class="image-popup gal-item">
                              <img src="../<?php echo htmlspecialchars($photo['path']); ?>" alt="Fotka galéria" class="img-fluid">
                          </a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted px-3">K tejto nehnuteľnosti nie sú nahrané žiadne ďalšie fotky.</p>
                <?php endif; ?>
              </div>
              
            </div>
          </div>
          
          <div class="col-lg-4">
            <div class="bg-white widget border rounded p-4 mb-4">
              <h3 class="h4 text-black widget-title mb-3">Kontaktovať makléra</h3>
              <div class="mb-3 border-bottom pb-3">
                  <strong class="d-block text-black"><?php echo htmlspecialchars($agent_name); ?></strong>
                  <span class="text-muted d-block">Tel: <?php echo htmlspecialchars($agent_phone); ?></span>
                  <span class="text-muted d-block">E-mail: <?php echo htmlspecialchars($agent_email); ?></span>
              </div>
              
              
            </div>

          
          </div>
          
        </div>
      </div>
    </div>

    <div class="site-section site-section-sm bg-light">
      <div class="container">
        <div class="row">
          <div class="col-12">
            <div class="site-section-title mb-5">
              <h2>Podobné ponuky</h2>
            </div>
          </div>
        </div>
      
        <div class="row mb-5">
          <div class="col-md-6 col-lg-4 mb-4">
            <div class="property-entry h-100">
              <a href="home.php" class="property-thumbnail">
                <img src="images/img_1.jpg" alt="Image" class="img-fluid">
              </a>
              <div class="p-4 property-body">
                <h2 class="property-title"><a href="home.php">Návrat na hlavný zoznam</a></h2>
                <p class="text-muted">Pre zobrazenie ďalších podobných nehnuteľností navštívte našu kompletnú ponuku.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

<?php 
include 'partials/footer.php';
?>