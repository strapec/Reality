<style>.site-loader { display: none !important; }</style>

<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once 'partials/header.php';

// Načítanie všetkých modelov
require_once '../../app/models/Post.php';
require_once '../../app/models/Category.php';
require_once '../../app/models/Location.php';

// Inicializácia modelov
$estateModel   = new Estate();
$categoryModel = new Category();
$locationModel = new Location();

// Načítanie čistých dát z DB
$allProperties = $estateModel->allhome(); 

// Načítanie kategórií a lokalít s poistkou, aby kód nespadol, ak by zlyhali
$categories = $categoryModel->allhome() ?: []; 
$locations  = $locationModel->allhome() ?: []; 

// Prvé 3 inzeráty do slideru
$sliderProperties = array_slice($allProperties, 0, 5); 
?>
<div class="slide-one-item home-slider owl-carousel">
    <?php if (!empty($sliderProperties)): ?>
        <?php foreach ($sliderProperties as $slide): ?>
            <?php 
                $s_title = $slide['title'] ?? 'Bez názvu';
                $s_price = $slide['price'] ?? 0;
                $s_type  = $slide['offer_type'] ?? 'Sale'; 
                $s_id    = $slide['ID_estate'] ?? $slide['id'] ?? 0;
                
                // Názov fotky z tabuľky photos (stĺpec path prepojený cez AS main_image)
                $s_image = $slide['main_image'] ?? ''; 

                if (strtolower($s_type) === 'rent' || strtolower($s_type) === 'for rent') {
                    $badgeText = 'Na prenájom';
                    $badgeClass = 'bg-success';
                } else {
                    $badgeText = 'Na predaj';
                    $badgeClass = 'bg-danger';
                }

                // Tvoja overená cesta pre prehliadač
                if (!empty($s_image)) {
                    $imagePath = "../" . htmlspecialchars($s_image);
                } else {
                    $imagePath = "images/hero_bg_1.jpg";
                }
            ?>
            
            <div class="site-blocks-cover overlay" style="background-image: url('<?php echo $imagePath; ?>');" data-aos="fade" data-stellar-background-ratio="0.5">
                <div class="container">
                  <div class="row align-items-center justify-content-center text-center">
                    <div class="col-md-10">
                      <span class="d-inline-block text-white px-3 mb-3 property-offer-type rounded <?php echo $badgeClass; ?>">
                          <?php echo $badgeText; ?>
                      </span>
                      <h1 class="mb-2"><?php echo htmlspecialchars($s_title); ?></h1>
                      <p class="mb-5"><strong class="h2 text-success font-weight-bold"><?php echo number_format($s_price, 0, ',', ' '); ?> €</strong></p>
                      <p><a href="property-details.php?id=<?php echo $s_id; ?>" class="btn btn-white btn-outline-white py-3 px-5 rounded-0 btn-2">Zobraziť detaily</a></p>
                    </div>
                  </div>
                </div>
            </div>  

        <?php endforeach; ?>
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
                <?php if (!empty($categories) && is_array($categories)): ?>
                    <?php foreach ($categories as $cat): ?>
                      <?php 
                          // Skontroluje veľké ID_category, malé id_category, alebo čisté id
                          $c_id   = $cat['ID_category'] ?? $cat['id_category'] ?? $cat['id'] ?? 0;
                          // Skontroluje stĺpec name, ak ho nenájde, skúsi title alebo category_name
                          $c_name = $cat['name'] ?? $cat['title'] ?? $cat['category_name'] ?? 'Neznáma';
                      ?>
                      <option value="<?php echo $c_id; ?>"><?php echo htmlspecialchars($c_name); ?></option>
                  <?php endforeach; ?>
                <?php endif; ?>
              </select>
            </div>
          </div>

          <div class="col-md-3">
            <label for="offer-type">Typ Ponuky</label>
            <div class="select-wrap">
              <span class="icon icon-arrow_drop_down"></span>
              <select name="offer-type" id="offer-type" class="form-control d-block rounded-0">
                <option value="">Všetky typy</option>
                <option value="FOR SALE">Na predaj</option>
                <option value="FOR RENT">Na prenájom</option>
              </select>
            </div>
          </div>

          <div class="col-md-3">
            <label for="location">Vybrať Lokalitu</label>
            <div class="select-wrap">
              <span class="icon icon-arrow_drop_down"></span>
              <select name="location" id="location" class="form-control d-block rounded-0">
                <option value="">Všetky lokality</option>
                <?php if (!empty($locations) && is_array($locations)): ?>
                    <?php foreach ($locations as $loc): ?>
                      <?php 
                          // Skontroluje veľké ID_location, malé id_location, alebo čisté id
                          $l_id   = $loc['ID_location'] ?? $loc['id_location'] ?? $loc['id'] ?? 0;
                          // Skontroluje stĺpec name, ak ho nenájde, skúsi title alebo location_name
                          $l_name = $loc['name'] ?? $loc['title'] ?? $loc['location_name'] ?? 'Neznáma';
                      ?>
                      <option value="<?php echo $l_id; ?>"><?php echo htmlspecialchars($l_name); ?></option>
                  <?php endforeach; ?>
                <?php endif; ?>
              </select>
            </div>
          </div>

          <div class="col-md-3">
            <input type="submit" class="btn btn-success text-white btn-block rounded-0" value="Hľadať">
          </div>
          
        </div>
      </form>
    </div>
  </div>
</div>

       

<div class="site-section site-section-sm bg-light">
  <div class="container">
  
    <div class="row mb-5">
      <?php if (!empty($allProperties)): ?>
          <?php foreach ($allProperties as $prop): ?>
              <?php 
                  // Načítanie hodnôt z databázy (s poistkami pre prípad prázdnych stĺpcov)
                  $p_id       = $prop['ID_estate'] ?? 0;
                  $p_title    = $prop['title'] ?? 'Bez názvu';
                  $p_location = $prop['location_name'] ?? 'Neznáma lokalita'; 
                  $p_price    = $prop['price'] ?? 0;
                  $p_beds     = $prop['bedrooms'] ?? 0;
                  $p_baths    = $prop['bathrooms'] ?? 0;
                  $p_sqft     = $prop['land_area'] ?? 0;
                  $p_image    = $prop['main_image'] ?? '';
                  $p_type     = $prop['offer_type'] ?? 'Predaj';
                  
                  // Dynamická farba štítku podľa typu ponuky
                  if (strtoupper($p_type) === 'RENT' || strtoupper($p_type) === 'FOR RENT') {
                      $badgeText = 'Na prenájom';
                      $badgeColor = 'bg-success';
                  } else {
                      $badgeText = 'Na predaj';
                      $badgeColor = 'bg-danger';
                  }

                  // Tvoja overená relatívna cesta k fotke
                  $p_imagePath = !empty($p_image) ? "../" . htmlspecialchars($p_image) : "images/img_1.jpg";
              ?>
              
              <div class="col-md-6 col-lg-4 mb-4">
                <div class="property-entry h-100">
                  <a href="property-details.php?id=<?php echo $p_id; ?>" class="property-thumbnail">
                    <div class="offer-type-wrap">
                      <span class="offer-type <?php echo $badgeColor; ?>"><?php echo $badgeText; ?></span>
                    </div>
                    <img src="<?php echo $p_imagePath; ?>" alt="<?php echo htmlspecialchars($p_title); ?>" class="img-fluid">
                  </a>
                  <div class="p-4 property-body">
                    <h2 class="property-title">
                      <a href="property-details.php?id=<?php echo $p_id; ?>"><?php echo htmlspecialchars($p_title); ?></a>
                    </h2>
                    <span class="property-location d-block mb-3">
                      <span class="property-icon icon-room"></span> <?php echo htmlspecialchars($p_location); ?>
                    </span>
                    <strong class="property-price text-primary mb-3 d-block text-success">
                      <?php echo number_format($p_price, 0, ',', ' '); ?> €
                    </strong>
                    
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
              
          <?php endforeach; ?>
      <?php else: ?>
          <div class="col-12 text-center py-5">
              <p class="lead text-muted">Momentálne sa v ponuke nenachádzajú žiadne nehnuteľnosti.</p>
          </div>
      <?php endif; ?>
    </div>

<div class="site-section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-7 text-center">
        <div class="site-section-title">
          <h2>Prečo si vybrať nás?</h2>
        </div>
        <p>Sme profesionálna realitná kancelária s dlhoročnou tradíciou. Naším cieľom je nájsť pre vás ideálne bývanie bez zbytočných starostí a poplatkov.</p>
      </div>
    </div>

    <div class="row">
      <div class="col-md-6 col-lg-4">
        <a href="#" class="service text-center">
          <span class="icon flaticon-house"></span>
          <h2 class="service-heading">Detailný prieskum</h2>
          <p>Analyzujeme trh a hľadáme tie najlepšie ponuky vo vybraných lokalitách.</p>
          <p><span class="read-more">Čítať viac</span></p>
        </a>
      </div>
      <div class="col-md-6 col-lg-4">
        <a href="#" class="service text-center">
          <span class="icon flaticon-sold"></span>
          <h2 class="service-heading">Úspešne predané</h2>
          <p>Máme za sebou stovky úspešne predaných nehnuteľností a spokojných klientov.</p>
          <p><span class="read-more">Čítať viac</span></p>
        </a>
      </div>
      <div class="col-md-6 col-lg-4">
        <a href="#" class="service text-center">
          <span class="icon flaticon-camera"></span>
          <h2 class="service-heading">Prvotriedna bezpečnosť</h2>
          <p>Garantujeme bezpečný a transparentný právny servis pri každej transakcii.</p>
          <p><span class="read-more">Čítať viac</span></p>
        </a>
      </div>
    </div>
  </div>
</div>

<div class="site-section">
  <div class="container">
    <div class="row mb-5 justify-content-center">
      <div class="col-md-7">
        <div class="site-section-title text-center">
          <h2>Naši Agenti</h2>
          <p>Náš tím certifikovaných maklérov je pripravený pomôcť vám v každom kroku procesu.</p>
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-md-6 col-lg-4 mb-5 mb-lg-5">
        <div class="team-member">
          <img src="../assets/images/person_1.jpg" alt="Image" class="img-fluid rounded mb-4">
          <div class="text">
            <h2 class="mb-2 font-weight-light text-black h4">Megan Smith</h2>
            <span class="d-block mb-3 text-white-opacity-05">Real Estate Agent</span>
            <p>Lorem ipsum dolor sit amet, consectetur adipisicing elit. Modi dolorem totam non quis facere blanditiis praesentium est.</p>
            <p>
              <a href="#" class="text-black p-2"><span class="icon-facebook"></span></a>
              <a href="#" class="text-black p-2"><span class="icon-twitter"></span></a>
              <a href="#" class="text-black p-2"><span class="icon-linkedin"></span></a>
            </p>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-lg-4 mb-5 mb-lg-5">
        <div class="team-member">
          <img src="../assets/images/person_2.jpg" alt="Image" class="img-fluid rounded mb-4">
          <div class="text">
            <h2 class="mb-2 font-weight-light text-black h4">Brooke Cagle</h2>
            <span class="d-block mb-3 text-white-opacity-05">Real Estate Agent</span>
            <p>Lorem ipsum dolor sit amet, consectetur adipisicing elit. Omnis, cumque vitae voluptates culpa earum similique corrupti.</p>
            <p>
              <a href="#" class="text-black p-2"><span class="icon-facebook"></span></a>
              <a href="#" class="text-black p-2"><span class="icon-twitter"></span></a>
              <a href="#" class="text-black p-2"><span class="icon-linkedin"></span></a>
            </p>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-lg-4 mb-5 mb-lg-5">
        <div class="team-member">
          <img src="../assets/images/person_3.jpg" alt="Image" class="img-fluid rounded mb-4">
          <div class="text">
            <h2 class="mb-2 font-weight-light text-black h4">Philip Martin</h2>
            <span class="d-block mb-3 text-white-opacity-05">Real Estate Agent</span>
            <p>Lorem ipsum dolor sit amet, consectetur adipisicing elit. Maiores illo iusto, inventore, iure dolorum officiis modi.</p>
            <p>
              <a href="#" class="text-black p-2"><span class="icon-facebook"></span></a>
              <a href="#" class="text-black p-2"><span class="icon-twitter"></span></a>
              <a href="#" class="text-black p-2"><span class="icon-linkedin"></span></a>
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php 
include 'partials/footer.php';
?>
