<?php
/**
 * Infinity Vape Shop — Homepage Countdown
 * Shown ONLY on the root homepage (/). All other site URLs remain active.
 */
$targetTs = isset($launch_timestamp) ? (int)$launch_timestamp : strtotime('2026-12-12 00:00:00');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Coming Soon | Infinity Vape Shop</title>
  <link rel="icon" type="image/jpeg" href="<?= function_exists('url') ? url('favicon.jpg') : 'favicon.jpg' ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html, body {
      height: 100%;
      font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
      background: #ffffff;
      color: #082142;
      -webkit-font-smoothing: antialiased;
    }
    .page-center {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 36px 20px;
    }
    .inner {
      width: 100%;
      max-width: 680px;
      text-align: center;
    }
    .brand-logo {
      height: 60px;
      width: auto;
      display: inline-block;
      margin-bottom: 24px;
    }
    .headline {
      font-size: clamp(28px, 4.8vw, 44px);
      font-weight: 800;
      line-height: 1.15;
      letter-spacing: -0.4px;
      color: #082142;
      margin-bottom: 14px;
    }
    .tagline {
      font-size: clamp(16px, 2.4vw, 20px);
      font-weight: 700;
      color: #f97316;
      margin-bottom: 14px;
    }
    .subcopy {
      font-size: 15px;
      line-height: 1.7;
      color: #526071;
      max-width: 560px;
      margin: 0 auto 24px;
      font-weight: 500;
    }
    .coming-label {
      font-size: 14px;
      font-weight: 800;
      letter-spacing: 2.2px;
      color: #082142;
      margin-bottom: 24px;
    }
    .timer-row {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 14px;
      max-width: 540px;
      margin: 0 auto;
    }
    .timer-cell {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 24px 12px 20px;
    }
    .timer-num {
      display: block;
      font-size: clamp(32px, 5vw, 48px);
      font-weight: 800;
      line-height: 1;
      color: #082142;
      font-variant-numeric: tabular-nums;
      margin-bottom: 8px;
    }
    .timer-unit {
      display: block;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 1.4px;
      text-transform: uppercase;
      color: #64748b;
    }
    @media (max-width: 540px) {
      .brand-logo { height: 48px; margin-bottom: 18px; }
      .timer-row { gap: 8px; }
      .timer-cell { padding: 18px 6px 15px; border-radius: 8px; }
    }
  </style>
</head>
<body>
  <main class="page-center">
    <div class="inner">
      <img src="<?= function_exists('url') ? url('infinityvapeshoplogo.jpg') : 'infinityvapeshoplogo.jpg' ?>" alt="Infinity Vape Shop Logo" class="brand-logo">

      <h1 class="headline">BIG THINGS ARE COMING!</h1>
      <p class="tagline">A New Way to Shop. A Better Way to Save.</p>
      <p class="subcopy">
        Something exciting is just around the corner. Get ready to discover more, shop smarter, and save bigger!
      </p>
      <p class="coming-label">COMING SOON!</p>

      <div class="timer-row" id="countdownTimer" data-target-ms="<?= $targetTs * 1000 ?>">
        <div class="timer-cell">
          <span class="timer-num" id="cdDays">00</span>
          <span class="timer-unit">Days</span>
        </div>
        <div class="timer-cell">
          <span class="timer-num" id="cdHours">00</span>
          <span class="timer-unit">Hours</span>
        </div>
        <div class="timer-cell">
          <span class="timer-num" id="cdMinutes">00</span>
          <span class="timer-unit">Minutes</span>
        </div>
        <div class="timer-cell">
          <span class="timer-num" id="cdSeconds">00</span>
          <span class="timer-unit">Seconds</span>
        </div>
      </div>
    </div>
  </main>

  <script>
    (function () {
      const timerEl = document.getElementById('countdownTimer');
      if (!timerEl) return;

      const targetMs = parseInt(timerEl.getAttribute('data-target-ms'), 10) || 0;
      const daysEl = document.getElementById('cdDays');
      const hoursEl = document.getElementById('cdHours');
      const minsEl = document.getElementById('cdMinutes');
      const secsEl = document.getElementById('cdSeconds');

      function pad(n) {
        return String(Math.max(0, n)).padStart(2, '0');
      }

      function tick() {
        const diff = targetMs - Date.now();
        if (diff <= 0) {
          daysEl.textContent = '00';
          hoursEl.textContent = '00';
          minsEl.textContent = '00';
          secsEl.textContent = '00';
          if (!window.__reloadedForLaunch) {
            window.__reloadedForLaunch = true;
            setTimeout(() => window.location.reload(), 1200);
          }
          return;
        }
        const totalSecs = Math.floor(diff / 1000);
        const days = Math.floor(totalSecs / 86400);
        const hours = Math.floor((totalSecs % 86400) / 3600);
        const mins = Math.floor((totalSecs % 3600) / 60);
        const secs = totalSecs % 60;

        daysEl.textContent = pad(days);
        hoursEl.textContent = pad(hours);
        minsEl.textContent = pad(mins);
        secsEl.textContent = pad(secs);
      }

      tick();
      setInterval(tick, 1000);
    })();
  </script>
</body>
</html>
