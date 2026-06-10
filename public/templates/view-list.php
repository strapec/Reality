<style>.site-loader { display: none !important; }</style>

<?php 
include_once 'partials/header.php';

// Načítanie modelov
require_once '../../app/models/Post.php';
require_once '../../app/models/Category.php';
require_once '../../app/models/Location.php';

$estateModel   = new Estate();
$categoryModel = new Category();
$locationModel = new Location();

// 1. Odchytenie hodnôt z GET dopytu filtra
$searchCategory  = $_GET['category'] ?? '';
$searchOfferType = $_GET['offer-type'] ?? '';
$searchLocation  = $_GET['location'] ?? '';

// 2. Načítanie dát na základe filtra
$searchResults = $estateModel->search($searchCategory, $searchOfferType, $searchLocation);

// Načítanie pomocných dát pre roletky filtra (s poistkami)
$categories = $categoryModel->allhome() ?: [];
$locations  = $locationModel->allhome() ?: [];

// Prvé 2 najnovšie z výsledkov vyhľadávania hodíme do slideru (podľa šablóny)
$sliderProperties = array_slice($searchResults, 0, 2);
?>

    <div class="slide-one-item home-slider owl-carousel">
      <?php if (!empty($sliderProperties)): ?>
          <?php foreach ($sliderProperties as $slide): ?>
              <?php 
                  $s_id    = $slide['ID_estate'] ?? $slide['id'] ?? 0;
                  $s_title = $slide['title'] ?? 'Bez názvu';
                  $s_price = $slide['price'] ?? 0;
                  $s_type  = $slide['offer_type'] ?? 'Sale';
                  $s_image = $slide['main_image'] ?? '';

                  $badgeText = (strtoupper($s_type) === 'RENT' || strtoupper($s_type) === 'FOR RENT') ? 'Na prenájom' : 'Na predaj';
                  $badgeClass = (strtoupper($s_type) === 'RENT' || strtoupper($s_type) === 'FOR RENT') ? 'bg-success' : 'bg-danger';
                  $imagePath = !empty($s_image) ? "../" . htmlspecialchars($s_image) : "images/hero_bg_1.jpg";
              ?>
              <div class="site-blocks-cover overlay" style="background-image: url('<?php echo $imagePath; ?>');" data-aos="fade" data-stellar-background-ratio="0.5">
                <div class="container">
                  <div class="row align-items-center justify-content-center text-center">
                    <div class="col-md-10">
                      <span class="d-inline-block text-white px-3 mb-3 property-offer-type rounded <?php echo $badgeClass; ?>"><?php echo $badgeText; ?></span>
                      <h1 class="mb-2"><?php echo htmlspecialchars($s_title); ?></h1>
                      <p class="mb-5"><strong class="h2 text-success font-weight-bold"><?php echo number_format($s_price, 0, ',', ' '); ?> €</strong></p>
                      <p><a href="property-details.php?id=<?php echo $s_id; ?>" class="btn btn-white btn-outline-white py-3 px-5 rounded-0 btn-2">Zobraziť detaily</a></p>
                    </div>
                  </div>
                </div>
              </div>  
          <?php endforeach; ?>
      <?php else: ?>
          <div class="site-blocks-cover overlay" style="background-image: url('images/hero_bg_1.jpg');" data-aos="fade" data-stellar-background-ratio="0.5">
            <div class="container">
              <div class="row align-items-center justify-content-center text-center">
                <div class="col-md-10">
                  <h1 class="mb-2">Výsledky vyhľadávania</h1>
                  <p class="mb-5">Upravte filter nižšie pre nájdenie vhodnej nehnuteľnosti.</p>
                </div>
              </div>
            </div>
          </div>
      <?php endif; ?>
    </div>

    <div class="site-section site-section-sm pb-0">
      <div class="container">
        <div class="row">
          <form action="view-list.php" method="GET" class="form-search col-md-12" style="margin-top: -100px;">
            <div class="row align-items-end">
              
              <div class="col-md-3">
                <label for="category">Kategória</label>
                <div class="select-wrap">
                  <span class="icon icon-arrow_drop_down"></span>
                  <select name="category" id="category" class="form-control d-block rounded-0">
                    <option value="">Všetky kategórie</option>
                    <?php foreach ($categories as $cat): ?>
                      <?php 
                          $c_id = $cat['ID_category'] ?? $cat['id'] ?? 0;
                          $c_name = $cat['name'] ?? 'Neznáma';
                          $selected = ($c_id == $searchCategory) ? 'selected' : '';
                      ?>
                      <option value="<?php echo $c_id; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($c_name); ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <div class="col-md-3">
                <label for="offer-type">Typ Ponuky</label>
                <div class="select-wrap">
                  <span class="icon icon-arrow_drop_down"></span>
                  <select name="offer-type" id="offer-type" class="form-control d-block rounded-0">
                    <option value="">Všetky typy</option>
                    <option value="FOR SALE" <?php echo ($searchOfferType === 'FOR SALE' || $searchOfferType === 'Sale') ? 'selected' : ''; ?>>Na predaj</option>
                    <option value="FOR RENT" <?php echo ($searchOfferType === 'FOR RENT' || $searchOfferType === 'Rent') ? 'selected' : ''; ?>>Na prenájom</option>
                  </select>
                </div>
              </div>

              <div class="col-md-3">
                <label for="location">Vybrať Lokalitu</label>
                <div class="select-wrap">
                  <span class="icon icon-arrow_drop_down"></span>
                  <select name="location" id="location" class="form-control d-block rounded-0">
                    <option value="">Všetky lokality</option>
                    <?php foreach ($locations as $loc): ?>
                      <?php 
                          $l_id = $loc['ID_location'] ?? $loc['id'] ?? 0;
                          $l_name = $loc['name'] ?? 'Neznáma';
                          $selected = ($l_id == $searchLocation) ? 'selected' : '';
                      ?>
                      <option value="<?php echo $l_id; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($l_name); ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <div class="col-md-3">
                <input type="submit" class="btn btn-success text-white btn-block rounded-0" value="Hľadať">
              </div>
            </div>
          </form>
        </div>  

        <div class="row">
          <div class="col-md-12">
            <div class="view-options bg-white py-3 px-3 d-md-flex align-items-center">
              <div class="mr-auto">
                <a href="home.php" class="icon-view view-module"><span class="icon-view_module"></span></a>
                <a href="view-list.php" class="icon-view view-list active"><span class="icon-view_list"></span></a>
              </div>
              <div class="ml-auto d-flex align-items-center">
                <div>
                  <span class="text-muted small">Nájdených ponúk: <strong><?php echo count($searchResults); ?></strong></span>
                </div>
              </div>
            </div>
          </div>
        </div>
       
      </div>
    </div>

    <div class="site-section site-section-sm bg-light">
      <div class="container">
      
        <?php if (!empty($searchResults)): ?>
            <?php foreach ($searchResults as $prop): ?>
                <?php 
                    $p_id       = $prop['ID_estate'] ?? $prop['id'] ?? 0;
                    $p_title    = $prop['title'] ?? 'Bez názvu';
                    $p_location = $prop['location_name'] ?? 'Neznáma lokalita'; 
                    $p_price    = $prop['price'] ?? 0;
                    $p_beds     = $prop['bedrooms'] ?? 0;
                    $p_baths    = $prop['bathrooms'] ?? 0;
                    $p_sqft     = $prop['land_area'] ?? 0;
                    $p_text     = $prop['text'] ?? 'Bez popisu.';
                    $p_image    = $prop['main_image'] ?? '';
                    $p_type     = $prop['offer_type'] ?? 'Sale';

                    $badgeText = (strtoupper($p_type) === 'RENT' || strtoupper($p_type) === 'FOR RENT') ? 'Na prenájom' : 'Na predaj';
                    $badgeColor = (strtoupper($p_type) === 'RENT' || strtoupper($p_type) === 'FOR RENT') ? 'bg-success' : 'bg-danger';
                    $p_imagePath = !empty($p_image) ? "../" . htmlspecialchars($p_image) : "images/img_2.jpg";
                ?>
                
                <div class="row mb-4">
                  <div class="col-md-12">
                    <div class="property-entry horizontal d-lg-flex">
                      <a href="property-details.php?id=<?php echo $p_id; ?>" class="property-thumbnail h-100">
                        <div class="offer-type-wrap">
                          <span class="offer-type <?php echo $badgeColor; ?>"><?php echo $badgeText; ?></span>
                        </div>
                        <img src="<?php echo $p_imagePath; ?>" alt="<?php echo htmlspecialchars($p_title); ?>" class="img-fluid">
                      </a>

                      <div class="p-4 property-body">
                        <h2 class="property-title"><a href="property-details.php?id=<?php echo $p_id; ?>"><?php echo htmlspecialchars($p_title); ?></a></h2>
                        <span class="property-location d-block mb-3"><span class="property-icon icon-room"></span> <?php echo htmlspecialchars($p_location); ?></span>
                        <strong class="property-price text-primary mb-3 d-block text-success"><?php echo number_format($p_price, 0, ',', ' '); ?> €</strong>
                        <p><?php echo htmlspecialchars(substr($p_text, 0, 180)) . '...'; ?></p>
                        
                        <ul class="property-specs-wrap mb-3 mb-lg-0">
                          <li>
                            <span class="property-specs">Izby</span>
                            <span class="property-specs-number"><?php echo (int)$p_beds; ?></span>
                          </li>
                          <li>
                            <span class="property-specs">Kúpeľne</span>
                            <span class="property-specs-number"><?php echo (int)$p_baths; ?></span>
                          </li>
                          <li>
                            <span class="property-specs">Rozloha</span>
                            <span class="property-specs-number"><?php echo number_format($p_sqft, 0, ',', ' '); ?> m²</span>
                          </li>
                        </ul>
                      </div>
                    </div>
                  </div>
                </div>
                
            <?php endforeach; ?>
        <?php else: ?>
            <div class="row">
              <div class="col-md-12 text-center py-5">
                <p class="lead text-muted">Zvoleným kritériám nevyhovujú žiadne ponuky.</p>
                <a href="home.php" class="btn btn-success text-white px-4 py-2 rounded-0">Zobraziť všetky nehnuteľnosti</a>
              </div>
            </div>
        <?php endif; ?>

        
        
      </div>
    </div>

  

<?php 
include 'partials/footer.php';
?>