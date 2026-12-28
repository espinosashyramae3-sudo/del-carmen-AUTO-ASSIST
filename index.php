<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>Del Carmen Poblacion Auto Assist — Mobile Mechanics</title>

  <meta
    name="description"
    content="Fast and reliable mobile auto repair and roadside assistance in Del Carmen Poblacion."
  >
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
  >

  <!-- External CSS -->
<link rel="stylesheet" href="css/style.css/index.css">

</head>

<body>

<!-- NAVIGATION -->
<header>
  <nav class="nav" aria-label="Main navigation">

    <!-- Logo and Website Name -->
    <a href="#top" class="brand">
      <img
        src="assets/images/logo.img/Del%20Carmen%20Poblacion%20Auto%20Auto%20Assist%20Logo.png"
        alt="Del Carmen Poblacion Auto Assist logo"
        class="logo"
      >
      <div>
        <b>Del Carmen Poblacion Auto Assist</b>
      </div>
    </a>


<!-- GET STARTED BUTTON -->
<div class="links" id="links">
  <a href="pages/Continue as.php" class="btn btn-get-started">
    Get Started
    <span aria-hidden="true">→</span>
  </a>
</div>


    <!-- Mobile Menu Button -->
    <button
      class="menu-btn"
      id="menuBtn"
      aria-label="Open navigation menu"
      aria-expanded="false"
      type="button"
    >
      
    </button>

  </nav>
</header>




  <main>

    <!-- HERO -->
    <section class="hero" id="top">
      <div class="wrap hero-grid">

        <div class="reveal">

          <span class="eyebrow">
            Auto mechanics · Del Carmen, Siargao
          </span>

          <h1 style="margin-top:14px">
            Back on the road —
            <span class="grad-text">fast.</span>
          </h1>

          <p class="lead">
            <strong>Reliable roadside assistance</strong> for drivers
            in Del Carmen Poblacion. Our mechanics come to your location
            and help diagnose or repair your vehicle.
          </p>

          <p class="lead">
            We believe that customers deserve
            <em>clear explanations and honest service</em>
            before approving a repair.
          </p>

          <div class="cta">
            <a href="#contact" class="btn btn-primary">
              Book a Service
            </a>

            <a href="#services" class="btn btn-ghost">
              See Services
            </a>
          </div>

          <div class="stats">
            <div>
              <b>4.9★</b>
              <span>Customer rating</span>
            </div>

            <div>
              <b>~10 min</b>
              <span>Sample response time</span>
            </div>

            <div>
              <b>Subject to Shop Availability</b>
              <span>Roadside assistance</span>
            </div>
          </div>

        </div>


        <div class="ticket reveal">

          <div class="live">
            <i></i>
            Sample service request
          </div>

          <div class="row">
            <small>VEHICLE</small>
            <p>Honda Beat · Motorcycle · Black</p>
          </div>

          <div class="row">
            <small>LOCATION</small>
            <p>Town Plaza</p>
          </div>

          <div class="row">
            <small>ISSUE</small>
            <p>Won't start — engine won’t turn over</p>
          </div>

          <div class="mech">
            <div class="who">
              <div class="avatar"></div>

              <div>
                <b>Sample mechanic</b>

                <small>
                  Estimated arrival:
                  <span id="eta">10</span> min
                </small>
              </div>
            </div>

            <button type="button">
              Track
            </button>
          </div>

          <div class="float">
            <small>ESTIMATED FIX</small>
            <b>₱800-1000</b>
          </div>

        </div>

      </div>
    </section>







    
    <!-- SERVICES -->
    <section id="services">


      
      <div class="wrap">

        <span class="eyebrow">What we do</span>

        <h2>Every repair, one call away</h2>

        <p class="lead">
          Our service covers common vehicle problems including
          batteries, brakes, tires, engine diagnostics and roadside
          emergencies.
        </p>

        <ul class="service-list">

          <li>
            <strong>Battery assistance:</strong>
            jump-starts, battery testing and battery replacement.
          </li>

          <li>
            <strong>Mechanical repairs:</strong>
            engine diagnostics, brakes, tires and basic repairs.
          </li>

          <li>
            <strong>Roadside assistance:</strong>
            towing, lockouts, fuel delivery and emergency support.
          </li>

        </ul>


        <div class="grid3">
     <!-- SERVICE 1 -->
<article class="card reveal">
  <div class="icon i-blue">⚡</div>

  <h3>Jump-start &amp; Battery</h3>

  <p>
    Get help with a dead battery, battery testing and
    roadside starting problems.
  </p>

  <div class="tag">Battery assistance</div>

  <!-- Show/Hide Details Button -->
<button
  type="button"
  class="service-toggle"
  aria-expanded="false"
  aria-controls="battery-details"
>
  <span class="button-text">Show More Details</span>
  <span class="toggle-icon" aria-hidden="true">+</span>
</button>

<div class="service-details" id="battery-details" hidden>
  <p><strong>Available Services:</strong></p>
  <ul>
    <li>Battery inspection and testing</li>
    <li>Jump-start assistance</li>
    <li>Battery replacement assistance</li>
  </ul>
  <p>Service availability depends on the repair shop.</p>
</div>
</article>

<!-- SERVICE 2 -->
<article class="card reveal">
  <div class="icon i-blue">🔧</div>

  <h3>Engine Repair &amp; Diagnostics</h3>

  <p>
    Get help identifying engine issues and common mechanical problems.
  </p>

  <div class="tag">Upfront inspection</div>

  <!-- Show/Hide Details Button -->
  <button
    type="button"
    class="service-toggle"
    aria-expanded="false"
    aria-controls="engine-details"
  >
    <span class="button-text">Show More Details</span>
    <span class="toggle-icon" aria-hidden="true">+</span>
  </button>

  <div class="service-details" id="engine-details" hidden>
    <p><strong>Available Services:</strong></p>
    <ul>
      <li>Basic engine inspection</li>
      <li>Engine troubleshooting</li>
      <li>Mechanical repair assessment</li>
    </ul>
    <p>The repair shop will confirm the problem and available repairs.</p>
  </div>
</article>


<!-- SERVICE 3 -->
<article class="card reveal">
  <div class="icon i-blue">◎</div>

  <h3>Tires &amp; Brakes</h3>

  <p>
    Find help for tire problems and brake-related concerns.
  </p>

  <div class="tag">Roadside support</div>

  <!-- Show/Hide Details Button -->
  <button
    type="button"
    class="service-toggle"
    aria-expanded="false"
    aria-controls="tires-details"
  >
    <span class="button-text">Show More Details</span>
    <span class="toggle-icon" aria-hidden="true">+</span>
  </button>

  <div class="service-details" id="tires-details" hidden>
    <p><strong>Available Services:</strong></p>
    <ul>
      <li>Tire inspection</li>
      <li>Flat tire assistance</li>
      <li>Brake inspection and assessment</li>
    </ul>
    <p>Ask the repair shop which tire and brake services it provides.</p>
  </div>
</article>


<!-- SERVICE 4 -->
<article class="card reveal">
  <div class="icon i-blue">🛢️</div>

  <h3>Oil Change &amp; Fluids</h3>

  <p>
    Maintain your vehicle with routine oil and fluid checks.
  </p>

  <div class="tag">Scheduled maintenance</div>

  <!-- Show/Hide Details Button -->
  <button
    type="button"
    class="service-toggle"
    aria-expanded="false"
    aria-controls="oil-details"
  >
    <span class="button-text">Show More Details</span>
    <span class="toggle-icon" aria-hidden="true">+</span>
  </button>

  <div class="service-details" id="oil-details" hidden>
    <p><strong>Available Services:</strong></p>
    <ul>
      <li>Engine oil change</li>
      <li>Fluid level inspection</li>
      <li>Basic maintenance checks</li>
    </ul>
    <p>Required products and service costs depend on your vehicle.</p>
  </div>
</article>


<!-- SERVICE 5 -->
<article class="card reveal">
  <div class="icon i-blue">❄️</div>

  <h3>Aircon &amp; Electrical</h3>

  <p>
    Get assistance with air-conditioning and electrical concerns.
  </p>

  <div class="tag">Diagnostic service</div>

  <!-- Show/Hide Details Button -->
  <button
    type="button"
    class="service-toggle"
    aria-expanded="false"
    aria-controls="aircon-details"
  >
    <span class="button-text">Show More Details</span>
    <span class="toggle-icon" aria-hidden="true">+</span>
  </button>

  <div class="service-details" id="aircon-details" hidden>
    <p><strong>Available Services:</strong></p>
    <ul>
      <li>Air-conditioning inspection</li>
      <li>Lighting and electrical checks</li>
      <li>Basic electrical troubleshooting</li>
    </ul>
    <p>More complex repairs may require an in-shop assessment.</p>
  </div>
</article>


<!-- SERVICE 6 -->
<article class="card reveal">
  <div class="icon i-blue">🚙</div>

  <h3>Towing &amp; Roadside Assist</h3>

  <p>
    Explore assistance options when your vehicle breaks down.
  </p>

  <div class="tag">Subject to Shop Availability</div>

  <!-- Show/Hide Details Button -->
  <button
    type="button"
    class="service-toggle"
    aria-expanded="false"
    aria-controls="towing-details"
  >
    <span class="button-text">Show More Details</span>
    <span class="toggle-icon" aria-hidden="true">+</span>
  </button>

  <div class="service-details" id="towing-details" hidden>
    <p><strong>Available Services:</strong></p>
    <ul>
      <li>Roadside assistance requests</li>
      <li>Towing service inquiries</li>
      <li>Breakdown support coordination</li>
    </ul>
    <p>Service coverage, availability, and fees must be confirmed.</p>
  </div>
</article>
</div>




        

        <!-- IMAGE -->
        <figure class="service-figure reveal">

          <img
            src="   assets/images/banner.img/A mechanic repairing a vehicle and providing automotive service (Index).jpg "
            alt="Automotive mechanic inspecting and working on a vehicle wheel"
            width="1200"
            height="800"
          >

          <figcaption>
          A mechanic repairing a vehicle and providing automotive service.
          </figcaption>

        </figure>

      </div>
    </section>





















    

    <!-- HOW IT WORKS -->
    <section id="process" class="why">

      <div class="wrap">

        <span class="eyebrow">How it works</span>

        <h2>Getting roadside help is simple</h2>

        <p class="lead">
          Follow these three steps to request assistance.
        </p>

        <ol class="booking-list">

          <li>
            <strong>Tell us where you are.</strong>
            Provide your location and vehicle information.
          </li>

          <li>
            <strong>Describe the problem.</strong>
            Explain what happened so the mechanic can prepare.
          </li>

          <li>
            <strong>Confirm the service.</strong>
            Review the available service information before
            proceeding with the repair.
          </li>

        </ol>


        <div class="grid3">

          <article class="card reveal">
            <small>01</small>

            <h3>Share your location</h3>

            <p>
              Give the service team enough information to find
              your vehicle.
            </p>
          </article>


          <article class="card reveal">
            <small>02</small>

            <h3>Explain the issue</h3>

            <p>
              Describe warning lights, unusual sounds or other
              symptoms.
            </p>
          </article>


          <article class="card reveal">
            <small>03</small>

            <h3>Get assistance</h3>

            <p>
              A mechanic can assess the situation and explain
              the next steps.
            </p>
          </article>

        </div>

      </div>
    </section>


    <!-- COVERAGE -->
    <section id="coverage">

      <div class="wrap">

        <div class="cov reveal">

          <div>

            <span class="eyebrow">Coverage</span>

            <h2>Serving Del Carmen Poblacion</h2>

            <p class="lead">
              Service availability depends on location, vehicle
              condition and the type of assistance required.
            </p>


            <div class="places">

              <div>
                <b>Town Plaza</b>
                <span>Poblacion area</span>
              </div>

              <div>
                <b>Public Market</b>
                <span>Poblacion area</span>
              </div>

              <div>
                <b>Del Carmen Pier</b>
                <span>Nearby roadside assistance</span>
              </div>

              <div>
                <b>Del Carmen Poblacion</b>
                <span>Other Areas in Poblacion</span>
              </div>

            </div>

          </div>

        </div>

      </div>
    </section>


    <!-- REVIEWS -->
    <section id="reviews">

      <div class="wrap">

        <span class="eyebrow">Reviews</span>

        <h2>Customer experiences</h2>

        <p class="lead">
          The following are sample customer-review cards for
          the website design.
        </p>


        <div class="grid3">

          <article class="card rev reveal">

            <div class="stars">★★★★★</div>

            <p>
          My Toktok had electrical problems, and they were able to diagnose and repair it right away. The service was smooth, honest, and professional. I’m very satisfied with their service.
            </p>

            <div class="who">

              <div class="avatar"></div>

              <div>
                <b>Liza M.</b>
                <span>Toktok owner</span>
              </div>

            </div>

          </article>


          <article class="card rev reveal">

            <div class="stars">★★★★★</div>

            <p>
             I was worried because my tricycle suddenly stopped working. They explained the problem clearly and repaired it properly. I’m very satisfied with their service.
            </p>

            <div class="who">

              <div class="avatar"></div>

              <div>
                <b>Jun P.</b>
                <span>Tricycle driver</span>
              </div>

            </div>

          </article>


          <article class="card rev reveal">

            <div class="stars">★★★★★</div>

            <p>
              My motorcycle was having engine problems, but they quickly found the issue and fixed it. The service was fast, affordable, and reliable,  smooth, honest, and professional.
            </p>

            <div class="who">

              <div class="avatar"></div>

              <div>
                <b>Ana R.</b>
                <span>Motorcycle owner</span>
              </div>

            </div>

          </article>

        </div>

      </div>
    </section>


    <!-- BANNER -->
    <section class="banner-section">

      <div class="wrap">

        <div class="banner reveal">

          <h2>
            Need roadside assistance?
          </h2>

          <p>
            Tell us where you are and describe the problem.
            We can use that information to determine what type
            of assistance may be required.
          </p>


          <div class="cta">

            <a href="#contact" class="btn btn-primary">
              Request Roadside Help
            </a>

            <a
              href="https://www.nhtsa.gov/vehicle-safety"
              target="_blank"
              rel="noopener noreferrer"
              class="btn btn-outline"
            >
              Vehicle Safety Information
            </a>

          </div>

        </div>

      </div>
    </section>




    
    <!-- CONTACT -->
    <section id="contact">

      <div class="wrap contact">

        <div class="reveal">

          <span class="eyebrow">Contact</span>

          <h2>Book a service</h2>

          <p class="lead">
            Fill in the details below so the service team can
            understand your vehicle problem.
          </p>


          <ul class="info">

            <li>
              <i>☎</i>
              +63 956 218 0298 · 24/7 hotline
            </li>

            <li>
              <i>⌖</i>
              National Highway, Poblacion, Del Carmen,
              Surigao del Norte
            </li>

            <li>
              <i>◷</i>
              Shop: Mon–Sun, 7:00 AM – 9:00 PM
            </li>

            <li>
              <i>✉</i>
              hello@delcarmenautoassist.com
            </li>

          </ul>


          <p class="about-link">
            Learn more about our services and project:

            <a href="#services">
              Read our About page
            </a>
          </p>

        </div>


        <form id="bookForm" class="reveal">

          <label for="name">Full name</label>

          <input
            id="name"
            required
            placeholder="Juan Dela Cruz"
          >


          <label for="phone">Phone number</label>

          <input
            id="phone"
            required
            type="tel"
            placeholder="+63 9XX XXX XXXX"
          >


          <label for="vehicle">Vehicle</label>

          <input
            id="vehicle"
            placeholder="e.g. Toyota Vios 2019"
          >


          <label for="service">Service needed</label>

          <select id="service" required>

            <option value="">
              Choose a service...
            </option>

            <option>
              Jump-start &amp; Battery
            </option>

            <option>
              Engine Repair &amp; Diagnostics
            </option>

            <option>
              Tires &amp; Brakes
            </option>

            <option>
              Oil Change &amp; Fluids
            </option>

            <option>
              Aircon &amp; Electrical
            </option>

            <option>
              Towing &amp; Roadside Assist
            </option>

          </select>


          <label for="issue">
            Describe the issue
          </label>

          <textarea
            id="issue"
            placeholder="Describe the vehicle problem..."
          ></textarea>


        <button
  class="btn btn-primary send-request-btn"
  type="submit"
>
  <span>➤</span> Send Request
</button>

          <p class="note">
            Send your requests.
          </p>


          <div
            class="ok"
            id="ok"
            role="status"
          >
            ✓ Request submitted.
          </div>

        </form>

      </div>
    </section>


    




<button id="backToTop" type="button" aria-label="Back to top">
    ↑
</button>

  </main>


  <!-- FOOTER -->
  <footer>

    <div class="wrap">

      <b>
        Del Carmen Poblacion Auto Assist
      </b>

      <span>
           © 2026 · Auto Repair Services
      </span>

    </div>

  </footer>


  <!-- jQuery Library: load this FIRST -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

  <!-- Your Existing JavaScript -->
  <script src="js/main.js/index.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>