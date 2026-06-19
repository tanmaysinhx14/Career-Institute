<?php 
  $root_directory = "/";
  $page_title     = "Routines | careerinstitute.co.in";
  $logo_href      = "../";
  $logo_text      = "Career Institute";

  require_once '../configurations/main.php';
  require_once '../components/header.php';
?>

<?php // Breadrumb
  $breadcrumb_url_1 = '../';
  $breadcrumb_title_1 = 'Service Pages';

  $breadcrumb_url_active = './';
  $breadcrumb_title_active = 'Routines';

  require_once ('../components/breadcrumb.php');
?>

<style>
  .routine-buttons {border: 0; border-bottom: 2px solid black; background: transparent; font-weight: 700; color: black; text-decoration: none !important}
  iframe {pointer-events: none !important;}
</style>

<div class="career-content" id="content-container">
  <?php
    // Function to Fetch Parameter Value based on Input of Parameter Name
    function getParameter(string $param): ?string {
      return isset($_GET[$param]) ? htmlspecialchars($_GET[$param]) : null;
    }
    $encryptedPageParam = getParameter('routine');

    // Function to Decrypt the Parameter Fetched
    function decrypt(string $data, string $key, string $iv): string {
      return openssl_decrypt(base64_decode($data), 'aes-256-cbc', $key, 0, $iv);
    }
    $key = 'sbv6v1fd32v1a9v8'; $iv = 'vqfv1q32ev0qfe1q'; // Important (Need to be same as Routine Sitemap Page) !!
    $decryptedPageParam = decrypt($encryptedPageParam, $key, $iv);

    if (strpos($decryptedPageParam, '-') !== false) { // The delimiter exists, so split the string into board and class
      list($class, $board) = explode('-', $decryptedPageParam);
    } 
    else {
      $class = $board = null;  

      echo '<script>
        alert("Clear your Browser History. Link is not valid now.");
        setTimeout(function() {
          window.location.href = "../routine-sitemap/";
        }, 1000); // 1-second delay before redirection
        </script>';
      exit();
    }
  ?>

  <section class="row align-items-center justify-content-center text-center">
    <div class="container col-12 px-7 p-0">
      <div class="row my-7">
        <div class="col-12 fw-bold " style="font-size: 32px;">
          Routine for 
          <?php echo isset($class) ? $class : null; ?>
          <?php echo isset($board) ? strtoupper($board) : null; ?>
        <span id="js-month"></span>
        <span id=js-academicyears></span>
      </div>
      <div>
        <p class="text-gray-800 fs-sm">
          Loading the Routine may take upto 10 seconds depending on your Network Speed. If it takes longer than expected, Click <span class="text-primary">Refresh the Page</span> or Check for the Possible <span class="text-primary">Network Issues</span>.
        </p>
      </div>
    </div>
    <div class="row d-flex mb-5 align-items-center justify-content-center">
      <div class="col-auto">
        <button class="btn btn-primary-subtle rounded-pill" onclick="reloadPage()">Refresh the Page</button>
      </div>
      <div class="col-auto">
        <a class="btn btn-primary-subtle rounded-pill" href="../routine-sitemap/">Return to Routine Sitemap</a>
      </div>
      <div class="col-auto">
        <a class="btn btn-danger-subtle rounded-pill" href="https://wa.me/+919661430521?text=I%27m%20facing%20problems%20with%20the%20Routine%20Link.%20Please%20check%20for%20possible%20issues." target="_blank">Report an Issue</a>
      </div>
    </div>
    <iframe class="mt-5 mb-12" 
            width="539" 
            height="710" 
            frameborder="0"
            src="<?php 
                  // CBSE Links 
                  if($decryptedPageParam === '5-cbse') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'CBSE\'!A1&Item=\'CBSE\'!A1%3AF34&wdInConfigurator=True&wdInConfigurator=True';
                  }
                  elseif($decryptedPageParam === '6-cbse') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'CBSE\'!H1&Item=\'CBSE\'!H1%3AM34&wdInConfigurator=True&wdInConfigurator=True';
                  }
                  elseif($decryptedPageParam === '7-cbse') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'CBSE\'!O1&Item=\'CBSE\'!O1%3AT34&wdInConfigurator=True&wdInConfigurator=True';
                  }
                  elseif($decryptedPageParam === '8-cbse') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'CBSE\'!V1&Item=\'CBSE\'!V1%3AAA34&wdInConfigurator=True&wdInConfigurator=True';
                  }
                  elseif($decryptedPageParam === '9-cbse (a)') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'CBSE\'!AC1&Item=\'CBSE\'!AC1%3AAH34&wdInConfigurator=True&wdInConfigurator=True';
                  }
                  elseif($decryptedPageParam === '9-cbse (b)') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'CBSE\'!AJ1&Item=\'CBSE\'!AJ1%3AAO34&wdInConfigurator=True&wdInConfigurator=True';
                  }
                  elseif($decryptedPageParam === '10-cbse (a)') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'CBSE\'!AQ1&Item=\'CBSE\'!AQ1%3AAV34&wdInConfigurator=True&wdInConfigurator=True';
                  }
                  elseif($decryptedPageParam === '10-cbse (b)') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'CBSE\'!AX1&Item=\'CBSE\'!AX1%3ABC34&wdInConfigurator=True&wdInConfigurator=True';
                  }
                  elseif($decryptedPageParam === '11-cbse') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'CBSE\'!BE1&Item=\'CBSE\'!BE1%3ABJ34&wdInConfigurator=True&wdInConfigurator=True';
                  }
                  elseif($decryptedPageParam === '12-cbse') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'CBSE\'!BL1&Item=\'CBSE\'!BL1%3ABQ34&wdInConfigurator=True&wdInConfigurator=True';
                  }

                  // BSEB Links
                  elseif($decryptedPageParam === '7-bseb') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'Bihar%20Board\'!A1&Item=\'Bihar%20Board\'!A1%3AF34&wdInConfigurator=True&wdInConfigurator=True';
                  }
                  elseif($decryptedPageParam === '8-bseb') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'Bihar%20Board\'!H1&Item=\'Bihar%20Board\'!H1%3AM34&wdInConfigurator=True&wdInConfigurator=True';
                  }
                  elseif($decryptedPageParam === '9-bseb') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'Bihar%20Board\'!O1&Item=\'Bihar%20Board\'!O1%3AT34&wdInConfigurator=True&wdInConfigurator=True';
                  }
                  elseif($decryptedPageParam === '10-bseb') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'Bihar%20Board\'!V1&Item=\'Bihar%20Board\'!V1%3AAA34&wdInConfigurator=True&wdInConfigurator=True';
                  }
                  elseif($decryptedPageParam === '11-bseb') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'Bihar%20Board\'!AC1&Item=\'Bihar%20Board\'!AC1%3AAH34&wdInConfigurator=True&wdInConfigurator=True';
                  }
                  elseif($decryptedPageParam === '12-bseb') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'Bihar%20Board\'!AJ1&Item=\'Bihar%20Board\'!AJ1%3AAO34&wdInConfigurator=True&wdInConfigurator=True';
                  }

                  // Arts Links
                  elseif($decryptedPageParam === '11-arts') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'Bihar%20Board\'!AJ1&Item=\'Bihar%20Board\'!AJ1%3AAO34&wdInConfigurator=True&wdInConfigurator=True';
                  }
                  elseif($decryptedPageParam === '12-arts') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'Bihar%20Board\'!BL1&Item=\'Bihar%20Board\'!BL1%3ABQ34&wdInConfigurator=True&wdInConfigurator=True';
                  }

                  // Humanities Links
                  elseif($decryptedPageParam === '11-humanities') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'Bihar%20Board\'!AQ1&Item=\'Bihar%20Board\'!AQ1%3AAV34&wdInConfigurator=True&wdInConfigurator=True';
                  }
                  elseif($decryptedPageParam === '12-humanities') {
                    echo 'https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell=\'Bihar%20Board\'!AX1&Item=\'Bihar%20Board\'!AX1%3ABC34&wdInConfigurator=True&wdInConfigurator=True';
                  }
                ?>"
            ></iframe>
  </section>
</div>

<?php // Footers
  require_once ('../components/bottom_credits.php');
  require_once ('../components/footer.php');
?>

<script>
  function reloadPage() {
    location.reload();
  }
</script>