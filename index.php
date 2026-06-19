  <?php 
    $root_directory = "/";
    $page_title     = "Career Institute | careerinstitute.co.in";
    $logo_href      = "/";
    $logo_text      = "Career Institute";
    
    require_once 'configurations/main.php';
    require_once 'components/header.php';
  ?>

  <style>
    .masked-text {
      background: rgb(103, 181, 255); 
      background: linear-gradient(135deg, rgba(103,181,255,1) 0%, rgba(186,0,241,1) 67%, rgba(255,0,236,1) 100%); 
      -webkit-background-clip: text; 
      background-clip: text; 
      -webkit-text-fill-color: transparent;
    }
  </style>
  
  <body>
    <section class="pt-4 pt-md-11">
      <div class="container">
        <div class="row align-items-center">
          <div class="col-12 col-md-5 col-lg-6 order-md-2">
            <img src="library/favicon/original512.png" 
                 style="width: 100vw;" 
                 class="img-fluid mb-6 mb-md-0" 
                 alt="..." 
                 data-aos="fade-up" 
                 data-aos-delay="200">
          </div>
          <div class="col-12 col-md-7 col-lg-6 order-md-1" data-aos="fade-up">
            <h1 class="display-3 text-center text-md-start">
              Welcome to 
                <br>
              <span class="display-3 text-primary fw-bolder">Career Institute</span>.
                <br>
            </h1>
            <h2 class="display-5 text-center text-md-start">
              एक विश्वसनीय शिक्षण संस्थान
            </h2>
            <p class="lead text-center text-md-start text-body-secondary mb-6 mb-lg-8">
              Excelling the Education since 1995! Get started with the Best with <span class="text-primary fw-bolder">Career Institute</span>.
            </p>
            <div class="text-center text-md-start">
              <a href="courses/" 
                class="btn btn-primary shadow lift p-2 px-3 mx-3">
                See Courses<i class="fa-solid fa-book-open-reader ms-2"></i>
              </a>
              <a href="#wtcs" class="btn btn-primary-subtle lift p-2 px-3" data-scroll='{"offset": 0}'>Take a Tour 
                <svg style="top: -1px; position: relative;" width="20px" height="20px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"> <path d="M7 17L17 7M17 7H8M17 7V16" stroke="#0040ff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path> </g>
                </svg>
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="py-8 py-md-11 border-bottom text-center" id="wtcs">
      <h1 class="mb-8 display-4 fw-bolder"  
          data-aos="fade-up" 
          data-aos-delay="50">
        Why to <span class="masked-text">Choose Us?</span>
      </h1>
      <div class="container">
        <div class="row">
          <div class="col-12 col-md-4" data-aos="fade-up" data-aos-delay="50">
            <div class="icon text-primary mb-3">
              <img width="50px" src="library/svg/date.svg"></img>
            </div>
            <h3>Experience of <?php echo date('Y') - 1995; ?> Years and Counting...</h3> 
            <p class="text-body-secondary mb-6 mb-md-0">
              Over the years, we've improved Teaching, Administration, and Student Support. This makes our Institute better, creating an environment for Impactful and Skillful Learning.
            </p>
          </div>
          <div class="col-12 col-md-4" data-aos="fade-up" data-aos-delay="50">
            <div class="icon text-primary mb-3">
              <img width="60" src="library/svg/books.svg">
            </div>
            <h3>Academic-Supportive Approach</h3>
            <p class="text-body-secondary mb-6 mb-md-0">
              We regularly conduct Chapter-Wise Tests, Mid-Term and Yearly Exams along with Quiz Contests and Rewarding Competitions to bring the most out the Students.
            </p>
          </div>
          <div class="col-12 col-md-4" data-aos="fade-up" data-aos-delay="100">
            <div class="icon text-primary mb-3">
              <img width="90" src="library/svg/graph-rising-to-the-right.svg">
            </div>
            <h3>Monitoring the Performance</h3>
            <p class="text-body-secondary mb-0">
              Facilities for One-to-One Doubt Assistance with Teachers and monthly Parent- Teacher- Meetings fosters Parent Involvement and offer Personalized Support.
            </p>
          </div>
        </div>
      </div>
    </section>

    <section class="pt-8 pt-md-11 bg-gradient-white">
      <div class="container">
        <div class="row align-items-center justify-content-between mb-8 mb-md-11">
          <div class="col-12 col-md-6 order-md-2" data-aos="fade-left">
            <h2>
              Students will get to learn the best
              <span class="text-success">from <span class="fw-bolder" data-typed='{"strings": ["Faculties.", "Mentors.", "Educators."]}'></span></span>
            </h2>
            <p class="fs-lg text-body-secondary mb-6">
              Our Institution features World-Class Teaching Facilities, from Smart Classes to One-To-One Intuition. Experienced Teachers guarantee Quality Education, Academic Excellence and Student Success.
            </p>
            <div class="row">
            <?php
            $items = [
                "Smart Classes",
                "Regular Chapter-Wise Tests, Study Materials and Assignments",
                "Half-Yearly, Yearly Examinations along with Set Practice and Mock Tests.",
                "Monthly Parents-Teacher Meetings",
                "World-Class Experienced Faculties",
                "Scholarships Tests upto 50% Concession",
                "24×7 CCTV Surveillance",
                "SMS Alert for Absence and Results"
            ];
            ?>

            <div class="col-12 col-lg-12">
            <?php foreach ($items as $index => $text): ?>
                <div class="d-flex <?= ($index == 1 || $index == 4) ? 'mb-lg-2' : '' ?>">
                    <div class="badge badge-rounded-circle text-bg-success-subtle mt-1 me-4">
                      <svg fill="#2f8717" viewBox="0 0 1920 1920" xmlns="http://www.w3.org/2000/svg" stroke="#2f8717">
                        <g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"> <path d="M852.517 606.04C722.804 666.467 612.48 770.67 502.075 923.02c-15.746 21.725-16.38 34.927-.205 46.602 11.372 8.209 17.98 5.583 34.542-12.088 2.217-2.38 2.217-2.38 4.484-4.84 14.318-15.505 25.852-28.662 50.49-57.274 81.407-94.538 121.17-133.45 182.968-169.038 53.478-30.795 100.476 14.462 91.527 72.38-2.51 16.258-6.836 28.257-17.978 54.022-4.432 10.249-6.302 14.707-8.38 20.171-20.085 52.8-37.002 96.846-72.451 188.834l-1.696 4.4c-10.718 27.813-10.718 27.813-21.427 55.62-46.426 120.661-74.598 194.652-103.665 272.901l-1.705 4.587c-7.8 20.975-11.474 30.871-15.534 41.881-33.306 90.321-52.353 149.007-66.84 211.427-2.262 9.713-2.262 9.713-4.556 19.584-8.162 35.31-12.53 58.062-14.972 81.448-4.222 40.439-.827 73.553 11.881 101.382 14.38 31.493 45.278 54.021 80.532 59.138 58.727 8.525 115.393 7.92 163.927-3.123 27.314-6.21 54.338-14.34 80.853-24.306 76.773-28.866 150.735-73.905 222.371-133.442 62.681-52.236 121.988-115.875 184.165-194.965 5.42-6.849 5.42-6.849 10.823-13.686 18.78-23.947 27.981-39.501 31.416-55.93 3.736-17.836-11.342-35.912-23.394-29.864-5.956 2.989-12.187 9.176-21.68 21.15-6.791 8.714-10.483 13.37-14.178 17.555-14.745 16.695-30.315 33.783-47.184 51.837-27.812 29.752-56.07 58.865-97.055 100.308-20.874 21.107-47.126 39.56-75.351 53.435-45.176 22.197-85.929-5.782-81.034-55.857 3.229-33.058 11.238-67.234 23.212-100.275 26.157-72.22 47.544-130.604 94.86-259.27 20.52-55.803 29.38-79.91 40.446-110.086 32.81-89.425 59-161.415 83.919-230.875 30.784-85.803 48.175-149.762 56.227-215.81 6.08-49.817-7.78-97.46-39.389-130.216-35.047-36.312-84.896-53.039-146.979-52.305-68.692.817-148.82 23.261-222.548 57.608Zm470.186-592.224c-123.444-48.028-271.57 34.483-296.373 165.169-17.984 94.72 17.4 176.498 89.622 210.751 143.165 67.897 314.982-40.897 314.989-199.468.007-88.211-37.668-148.991-108.238-176.452Z"></path> </g>
                      </svg>
                    </div>
                    <p class="text-success <?= ($index == 1 || $index == 4) ? 'mb-lg-0' : '' ?>">
                        <?= $text ?>
                    </p>
                </div>
            <?php endforeach; ?>
            </div>
            </div>
          </div>
          <div class="col-12 col-md-6 col-lg-5 order-md-1" data-aos="fade-right">
            <div class="card lift lift-lg mt-5 mt-lg-0">
              <img src="library/img/high_school_teaching.jpg" 
                    alt="..." 
                    class="card-img-top" 
                    style="border-radius: 10px;">
            </div>
          </div>
        </div>
        <div class="row align-items-center justify-content-center text-center" id="see-the-courses">
          <div class="col-12" data-aos="fade-right">
            <h2>We have Lots of Courses <span class="text-primary fw-bolder">to Enroll In.</span></h2>
            <p class="fs-lg text-body-secondary mb-6">
              We have more than 10+ Active Courses, ranging from Middle to Senior Secondary Courses along with Competitive Courses where you could get Enrolled into, depending on your needs.
            </p>
            <a class="badge rounded-pill bg-primary-subtle text-primary" 
              href="courses/">
              <span class="d-flex align-items-center fs-lg">
                See All Courses 
                <svg class="ms-3" fill="#0028f0" width="24px" height="24px" viewBox="0 0 32 32" version="1.1" xmlns="http://www.w3.org/2000/svg" stroke="#0028f0" stroke-width="0.00032">
                  <g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round" stroke="#CCCCCC" stroke-width="0.256"></g><g id="SVGRepo_iconCarrier"> <title>eye</title> <path d="M0 16q0.064 0.128 0.16 0.352t0.48 0.928 0.832 1.344 1.248 1.536 1.664 1.696 2.144 1.568 2.624 1.344 3.136 0.896 3.712 0.352 3.712-0.352 3.168-0.928 2.592-1.312 2.144-1.6 1.664-1.632 1.248-1.6 0.832-1.312 0.48-0.928l0.16-0.352q-0.032-0.128-0.16-0.352t-0.48-0.896-0.832-1.344-1.248-1.568-1.664-1.664-2.144-1.568-2.624-1.344-3.136-0.896-3.712-0.352-3.712 0.352-3.168 0.896-2.592 1.344-2.144 1.568-1.664 1.664-1.248 1.568-0.832 1.344-0.48 0.928zM10.016 16q0-2.464 1.728-4.224t4.256-1.76 4.256 1.76 1.76 4.224-1.76 4.256-4.256 1.76-4.256-1.76-1.728-4.256zM12 16q0 1.664 1.184 2.848t2.816 1.152 2.816-1.152 1.184-2.848-1.184-2.816-2.816-1.184-2.816 1.184l2.816 2.816h-4z"></path> </g>
                </svg>
              </span>
            </a>
          </div>
        </div>
      </div>
    </div>
    </section>

    <section class="pt-10 pt-md-12">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-12 col-md-10 col-lg-8 text-center">
            <h2>
              Our Students are our Biggest Fans.<br> Hear from <span class="masked-text fw-bolder">the Masters!</span>
            </h2>
            <p class="fs-lg text-body-secondary">We don't like to brag, but we don't mind letting our Students do it for us. Here are a few nice things folks have said about our Institute over the years.</p>
          </div>
        </div>
        <div class="row">
          <div class="col-12">
            <div class="card card-row shadow-light-lg mb-6">
              <div class="row gx-0">
                <div class="col-12 col-md-6">
                  <div class="card-img-slider" data-flickity='{"fade": true, "imagesLoaded": true, "pageDots": false, "prevNextButtons": false, "asNavFor": "#blogSlider", "draggable": false}'>
                    <a class="card-img-start position-absolute d-block w-100 bg-cover" style="background-image: url(library/img/student_reviewing.jpg);">
                      <img src="library/img/student_reviewing.jpg" alt="..." class="img-fluid d-md-none invisible">
                    </a>
                  </div>
                  <div class="shape shape-end shape-fluid-y text-white d-none d-md-block">
                    <svg viewBox="0 0 112 690" fill="none" xmlns="http://www.w3.org/2000/svg">
                      <path d="M116 0H51v172C76 384 0 517 0 517v173h116V0z" fill="currentColor"/>
                    </svg>       
                  </div>
                </div>
                <div class="col-12 col-md-6 position-md-static">
                  <div class="position-md-static" data-flickity='{"wrapAround": true, "pageDots": false, "adaptiveHeight": true}' id="blogSlider">
                    <div class="w-100">
                      <div class="card-body">
                        <blockquote class="blockquote text-center mb-0">
                          <p class="mb-5 mb-md-7">“Highly recommend Career Institute! Exceptional teachers bring passion and dedication. Convenient two-shift classes for flexibility. Impressed with the commitment to quality education. Solid 5/5 stars.”</p>
                          <footer class="blockquote-footer"><span class="h6 text-uppercase">ANURADHA KUMARI</span></footer>
                        </blockquote>
                      </div>
                    </div>
                    <div class="w-100">
                      <div class="card-body">
                        <blockquote class="blockquote text-center mb-0">
                          <p class="mb-5 mb-md-7">“Highly recommend Career Institute! One of the best in the locality, it boasts exceptional teachers and a flexible class schedule. Their commitment to top-notch education is truly impressive.”</p>
                          <footer class="blockquote-footer"><span class="h6 text-uppercase">R. K. Triphati</span></footer>
                        </blockquote>
                      </div>
                    </div>
                    <div class="w-100">
                      <div class="card-body">
                        <blockquote class="blockquote text-center mb-0">
                          <p class="mb-5 mb-md-7">“Absolute gem! Career Institute is a local standout with unparalleled educators. The class schedule offers the perfect blend of flexibility. Undoubtedly, top-tier Institution deserving of a 5-star rating!”</p>
                          <footer class="blockquote-footer"><span class="h6 text-uppercase">Saurabh Shubham</span></footer>
                        </blockquote>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="pt-2 pb-7 pt-md-2 pb-md-7">
      <div class="container">
        <div class="row align-items-center text-center">
          <div class="d-flex">
            <div class="pe-5">
              <h3 class="mb-0"><span data-countup='{"startVal": 0}' data-to="97" data-aos data-aos-id="countup:in"></span>%</h3>
              <p class="text-gray-700 mb-0">Satisfaction</p>
            </div>
            <div class="border-start border-gray-300"></div>
            <div class="px-5">
              <h3 class="mb-0"><span data-countup='{"startVal": 0}' data-to="120" data-aos data-aos-id="countup:in"></span>+</h3>
              <p class="text-gray-700 mb-0">Reviews</p>
            </div>
            <div class="border-start border-gray-300"></div>
            <div class="ps-5">
              <h3 class="mb-0"><span data-countup='{"startVal": 0}' data-to="9000" data-aos data-aos-id="countup:in"></span>+</h3>
              <p class="text-gray-700 mb-0">Students</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="pt-7 pb-8 py-md-11 bg-dark">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-12 col-md-10 col-lg-8 text-center">
            <h1 class="display-7 text-white ">Get Access to our <span class="masked-text fw-bolder">Paid Batches</span> Now!</h1>
            <p class="fs-lg text-body-secondary mb-6 mb-md-8">Take a Glance at our Courses, Take a Moment to Consider, then Make your Move! Explore the Options and Decide with Confidence.</p>
            <a href="contactUs/" class="rounded-pill bg-primary text-white mt-n2 p-2 px-4 lift text-decoration-none">
              Ways to Contact Us 
              <svg width="24px" height="24px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"> <path d="M7 17L17 7M17 7H8M17 7V16" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path> </g>
              </svg>
            </a>
          </div>
        </div>
      </div>
    </section>

    <footer class="mt-5 py-md-7">
      <div class="container">
        <div class="row">
          <div class="col-12 col-md-8 col-lg-8">
            <h3 class="display-3 text-md-start">
              <span class="text-primary logo-lg fw-bolder">Career Institute</span>
            </h3>
            <h3 class="display-6 text-md-start fw-normal mb-6">एक विश्वसनीय शिक्षण संस्थान</h3>
            <ul class="list-unstyled list-inline list-social mb-6 mb-md-0">
              <li class="list-inline-item list-social-item me-3">
                <a href="https://www.instagram.com/ci_patna/" class="text-decoration-none">
                  <img src="library/svg/instagram.svg" width="30" alt="...">
                </a>
              </li>
              <li class="list-inline-item list-social-item me-3">
                <a href="https://www.facebook.com/kankarbaghpatna20" class="text-decoration-none">
                  <img src="library/svg/facebook.svg" width="30" alt="...">
                </a>
              </li>
              <li class="list-inline-item list-social-item me-3">
                <a href="https://wa.me/+919661430521" class="text-decoration-none">
                  <img src="library/svg/whatsapp.svg" width="30" alt="...">
                </a>
              </li>
              <li class="list-inline-item list-social-item">
                <a href="https://t.me/+919661430521" class="text-decoration-none">
                  <img src="library/svg/telegram.svg" width="30" alt="...">
                </a>
              </li>
              <li class="list-inline-item list-social-item">
                <a href="https://maps.app.goo.gl/q4mrhtPhQDkGeKZc7" class="text-decoration-none">
                  <img src="library/svg/google-maps.svg" width="30" alt="...">
                </a>
              </li>
            </ul>
          </div>
          <div class="col-6 col-md-2 col-lg-2">
            <h6 class="fw-bold text-uppercase text-gray-700">
              Information
            </h6>
            <ul class="list-unstyled text-body-secondary mb-6 mb-md-8 mb-lg-0">
              <li class="mb-3">
                <a href="aboutUs/" class="text-reset text-decoration-none">About Us</a>
              </li>
              <li class="mb-3">
                <a href="ourMission/" class="text-reset text-decoration-none">Our Mission</a>
              </li>
              <li class="mb-3">
                <a href="directorMessage/" class="text-reset text-decoration-none">Director's Message</a>
              </li>
              <li>
                <a href="faculties/" class="text-reset text-decoration-none">Faculties</a>
              </li>
            </ul>
          </div>
          <div class="col-6 col-md-2 col-lg-2">
            <h6 class="fw-bold text-uppercase text-gray-700">SERVICES</h6>
            <ul class="list-unstyled text-body-secondary mb-0">
              <li class="mb-3">
                <a href="terms&Service/" class="text-reset text-decoration-none">Terms of Service</a>
              </li>
              <li class="mb-3">
                <a href="sitemaps/" class="text-reset text-decoration-none">Sitemap</a>
              </li>
              <li>
                <a href="changelogs/" class="text-reset text-decoration-none">Changelogs</a>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </footer>

    <?php require_once 'components/bottom_credits.php'; ?>
  </body>

  <?php require_once 'components/footer.php'; ?>
</html>