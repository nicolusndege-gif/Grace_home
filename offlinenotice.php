<!-- MODERN RESPONSIVE NETWORK STATUS COMPONENT -->
<style>
  #network-overlay-bg {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.75);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    z-index: 999998;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.35s cubic-bezier(0.4, 0, 0.2, 1), visibility 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    pointer-events: none;
  }

  #network-overlay-bg.visible {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
  }

  #network-status-card {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) scale(0.6) rotate(-3deg);
    background: #ffffff;
    color: #1e293b;
    padding: 38px 28px 30px 28px;
    border-radius: 32px;
    border: 4px solid #1e1e1e;
    box-shadow: 0 18px 0 0 #1e1e1e, 0 30px 50px rgba(0, 0, 0, 0.35);
    z-index: 999999;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 16px;
    max-width: 410px;
    width: 90%;
    opacity: 0;
    visibility: hidden;
    transition: transform 0.45s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.35s ease, visibility 0.35s ease, border-color 0.3s ease;
    pointer-events: none;
    overflow: hidden;
  }

  #network-status-card.visible {
    opacity: 1;
    visibility: visible;
    transform: translate(-50%, -50%) scale(1) rotate(0deg);
    pointer-events: auto;
  }

  /* Decorative Floating Particles */
  .net-particle {
    position: absolute;
    border-radius: 50%;
    border: 2px solid #1e1e1e;
    pointer-events: none;
  }

  .net-particle-1 {
    width: 18px;
    height: 18px;
    background: #ff5252;
    top: 18px;
    left: 20px;
    animation: particle-bounce 2.8s ease-in-out infinite;
  }

  .net-particle-2 {
    width: 14px;
    height: 14px;
    background: #10b981;
    bottom: 20px;
    right: 22px;
    animation: particle-bounce 2.2s ease-in-out infinite reverse;
  }

  /* 3D Network Router & Wi-Fi Unit */
  .net-icon-wrapper {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 4px;
  }

  .net-wifi-pulse {
    position: absolute;
    width: 95px;
    height: 95px;
    border-radius: 50%;
    background: rgba(239, 68, 68, 0.2);
    animation: wifi-pulse-ring 2s cubic-bezier(0.215, 0.61, 0.355, 1) infinite;
    transition: background 0.3s ease;
  }

  #network-status-card.state-online .net-wifi-pulse {
    background: rgba(16, 185, 129, 0.2);
  }

  .net-icon-3d {
    width: 86px;
    height: 86px;
    background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
    color: #ff5252;
    border: 4px solid #1e1e1e;
    border-radius: 26px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 8px 0 0 #1e1e1e;
    animation: float-net-card 2.6s ease-in-out infinite;
    position: relative;
    z-index: 2;
    transition: color 0.3s ease, background 0.3s ease;
  }

  #network-status-card.state-online .net-icon-3d {
    color: #10b981;
    background: linear-gradient(135deg, #064e3b 0%, #022c22 100%);
  }

  /* Embedded Inline SVG Styles */
  .net-svg-icon {
    width: 42px;
    height: 42px;
    fill: currentColor;
  }

  .net-btn-svg {
    width: 18px;
    height: 18px;
    fill: currentColor;
  }

  .spin-animation {
    animation: spin 1s linear infinite;
  }

  /* Signal Wave Indicator Badge */
  .net-wave-indicator {
    position: absolute;
    top: -12px;
    font-size: 13px;
    font-weight: 800;
    color: #ffffff;
    background: #ff5252;
    border: 2px solid #1e1e1e;
    padding: 2px 10px;
    border-radius: 12px;
    z-index: 3;
    box-shadow: 0 3px 0 0 #1e1e1e;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  /* Content Text Section */
  .net-content {
    display: flex;
    flex-direction: column;
    gap: 6px;
  }

  .net-title {
    font-weight: 800;
    font-size: 22px;
    color: #0f172a;
    letter-spacing: -0.5px;
    line-height: 1.2;
  }

  .net-desc {
    font-size: 14px;
    color: #64748b;
    line-height: 1.5;
    font-weight: 600;
  }

  /* Connection Status Badge */
  .net-status-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #f1f5f9;
    border: 2.5px solid #1e1e1e;
    padding: 6px 16px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 800;
    color: #334155;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    box-shadow: 0 3px 0 0 #1e1e1e;
  }

  .net-status-dot {
    width: 9px;
    height: 9px;
    background: #ef4444;
    border-radius: 50%;
    border: 1px solid #1e1e1e;
    animation: status-dot-blink 1.2s infinite ease-in-out;
  }

  #network-status-card.state-online .net-status-dot {
    background: #10b981;
    animation: none;
  }

  /* Action Buttons */
  .net-action-btn {
    background: #dfff00;
    color: #0f172a;
    border: 3.5px solid #1e1e1e;
    padding: 13px 28px;
    border-radius: 18px;
    font-size: 14.5px;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 6px 0 0 #1e1e1e;
    transition: all 0.15s cubic-bezier(0.4, 0, 0.2, 1);
    margin-top: 4px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    justify-content: center;
  }

  .net-action-btn:hover {
    background: #ccf000;
    transform: translateY(-2px);
    box-shadow: 0 8px 0 0 #1e1e1e;
  }

  .net-action-btn:active {
    transform: translateY(4px);
    box-shadow: 0 2px 0 0 #1e1e1e;
  }

  .net-action-btn.btn-online-success {
    background: #10b981;
    color: #ffffff;
  }

  .net-action-btn.btn-online-success:hover {
    background: #059669;
  }

  /* Keyframe Animations */
  @keyframes float-net-card {
    0%, 100% { transform: translateY(0) rotate(0deg); }
    50% { transform: translateY(-8px) rotate(-3deg); }
  }

  @keyframes wifi-pulse-ring {
    0% { transform: scale(0.85); opacity: 0.8; }
    100% { transform: scale(1.45); opacity: 0; }
  }

  @keyframes particle-bounce {
    0%, 100% { transform: translateY(0) scale(1); }
    50% { transform: translateY(-6px) scale(1.1); }
  }

  @keyframes status-dot-blink {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.3; }
  }

  @keyframes spin {
    100% { transform: rotate(360deg); }
  }

  .swal2-cartoon-popup {
    border: 3.5px solid #1e1e1e !important;
    border-radius: 28px !important;
    box-shadow: 0 12px 0 0 #1e1e1e !important;
    font-family: inherit !important;
  }
</style>

<!-- Backdrop Overlay -->
<div id="network-overlay-bg"></div>

<!-- 3D Network Alert Card Container -->
<div id="network-status-card">
  <div class="net-particle net-particle-1"></div>
  <div class="net-particle net-particle-2"></div>

  <div class="net-icon-wrapper">
    <div class="net-wifi-pulse"></div>
    <div class="net-wave-indicator" id="netWaveBadge">Offline</div>
    <div class="net-icon-3d" id="netMainIcon">
      <!-- Offline SVG Icon -->
      <svg class="net-svg-icon" viewBox="0 0 24 24">
        <path d="M23.64 7c-.45-.34-4.93-4-11.64-4-1.5 0-2.89.19-4.15.48L18.18 13.8 23.64 7zM3.27 1.44 2 2.72l2.05 2.06C1.9 6.02.47 7.21.36 7.31l11.63 14.49 3.12-3.88 4.17 4.17 1.27-1.27L3.27 1.44z"/>
      </svg>
    </div>
  </div>

  <div class="net-content">
    <span class="net-title" id="netTitle">Connection Interrupted</span>
    <span class="net-desc" id="netDesc">We lost link with your internet network. Re-establish connection to sync changes smoothly.</span>
  </div>

  <div class="net-status-badge">
    <span class="net-status-dot" id="netStatusDot"></span>
    <span id="netStatusText">Offline Mode</span>
  </div>

  <button class="net-action-btn" id="netActionBtn" onclick="manualConnectionCheck()">
    <svg class="net-btn-svg" viewBox="0 0 24 24"><path d="M17.65 6.35A7.958 7.958 0 0 0 12 4c-4.42 0-7.99 3.58-7.99 8s3.57 8 7.99 8c3.73 0 6.84-2.55 7.73-6h-2.08A5.99 5.99 0 0 1 12 18c-3.31 0-6-2.69-6-6s2.69-6 6-6c1.66 0 3.14.69 4.22 1.78L13 11h7V4l-2.35 2.35z"/></svg>
    Verify Network
  </button>
</div>

<script>
  // SVG Templates for offline-safe rendering
  const SVG_OFFLINE = `<svg class="net-svg-icon" viewBox="0 0 24 24"><path d="M23.64 7c-.45-.34-4.93-4-11.64-4-1.5 0-2.89.19-4.15.48L18.18 13.8 23.64 7zM3.27 1.44 2 2.72l2.05 2.06C1.9 6.02.47 7.21.36 7.31l11.63 14.49 3.12-3.88 4.17 4.17 1.27-1.27L3.27 1.44z"/></svg>`;
  const SVG_ONLINE = `<svg class="net-svg-icon" viewBox="0 0 24 24"><path d="M12 3C6.95 3 2.55 5.25.34 8.71l10.55 13.21c.58.72 1.64.72 2.22 0l10.55-13.21C21.45 5.25 17.05 3 12 3z"/></svg>`;
  const SVG_REFRESH = `<svg class="net-btn-svg" viewBox="0 0 24 24"><path d="M17.65 6.35A7.958 7.958 0 0 0 12 4c-4.42 0-7.99 3.58-7.99 8s3.57 8 7.99 8c3.73 0 6.84-2.55 7.73-6h-2.08A5.99 5.99 0 0 1 12 18c-3.31 0-6-2.69-6-6s2.69-6 6-6c1.66 0 3.14.69 4.22 1.78L13 11h7V4l-2.35 2.35z"/></svg>`;
  const SVG_CHECK = `<svg class="net-btn-svg" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>`;
  const SVG_SPINNER = `<svg class="net-btn-svg spin-animation" viewBox="0 0 24 24"><path d="M12 4V1L8 5l4 4V6c3.31 0 6 2.69 6 6 0 1.01-.25 1.97-.7 2.8l1.46 1.46A7.93 7.93 0 0 0 20 12c0-4.42-3.58-8-8-8zm0 14c-3.31 0-6-2.69-6-6 0-1.01.25-1.97.7-2.8L5.24 7.74A7.93 7.93 0 0 0 4 12c0 4.42 3.58 8 8 8v3l4-4-4-4v3z"/></svg>`;

  let wasOffline = false;

  function handleNetworkChange() {
    const card = document.getElementById('network-status-card');
    const overlay = document.getElementById('network-overlay-bg');
    const title = document.getElementById('netTitle');
    const desc = document.getElementById('netDesc');
    const statusText = document.getElementById('netStatusText');
    const waveBadge = document.getElementById('netWaveBadge');
    const icon = document.getElementById('netMainIcon');
    const btn = document.getElementById('netActionBtn');

    if (!navigator.onLine) {
      wasOffline = true;
      card.classList.remove('state-online');
      card.classList.add('visible');
      overlay.classList.add('visible');
      document.body.style.overflow = 'hidden';

      waveBadge.textContent = 'Offline';
      waveBadge.style.background = '#ff5252';

      icon.innerHTML = SVG_OFFLINE;
      title.textContent = 'Connection Interrupted';
      desc.textContent = 'We lost link with your internet network. Re-establish connection to sync changes smoothly.';
      statusText.textContent = 'Offline Mode';

      btn.className = 'net-action-btn';
      btn.innerHTML = `${SVG_REFRESH} Verify Network`;
      btn.onclick = manualConnectionCheck;
    } 
    else if (navigator.onLine && wasOffline) {
      card.classList.add('state-online', 'visible');
      overlay.classList.add('visible');

      waveBadge.textContent = 'Connected';
      waveBadge.style.background = '#10b981';

      icon.innerHTML = SVG_ONLINE;
      title.textContent = 'Network Restored!';
      desc.textContent = 'Your internet connection is back online. You are ready to continue working.';
      statusText.textContent = 'Online & Active';

      btn.className = 'net-action-btn btn-online-success';
      btn.innerHTML = `${SVG_CHECK} Continue Working`;
      btn.onclick = dismissNetworkNotice;

      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'success',
          title: 'Back Online!',
          text: 'Internet connection successfully re-established.',
          timer: 3000,
          showConfirmButton: false,
          customClass: { popup: 'swal2-cartoon-popup' }
        });
      }

      setTimeout(() => {
        dismissNetworkNotice();
      }, 3500);
    }
  }

  function dismissNetworkNotice() {
    const card = document.getElementById('network-status-card');
    const overlay = document.getElementById('network-overlay-bg');
    if (card) card.classList.remove('visible', 'state-online');
    if (overlay) overlay.classList.remove('visible');
    document.body.style.overflow = '';
    wasOffline = false;
  }

  function manualConnectionCheck() {
    const btn = document.getElementById('netActionBtn');
    if (btn) {
      btn.innerHTML = `${SVG_SPINNER} Testing Link...`;
      btn.style.pointerEvents = 'none';
    }

    setTimeout(() => {
      if (navigator.onLine) {
        handleNetworkChange();
      } else {
        if (btn) {
          btn.innerHTML = `${SVG_REFRESH} Verify Network`;
          btn.style.pointerEvents = 'auto';
        }
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'error',
            title: 'Still Offline',
            text: 'Unable to reach the internet. Please verify your connection.',
            confirmButtonColor: '#ff5252',
            customClass: { popup: 'swal2-cartoon-popup' }
          });
        }
      }
    }, 1000);
  }

  window.addEventListener('online', handleNetworkChange);
  window.addEventListener('offline', handleNetworkChange);

  document.addEventListener('DOMContentLoaded', () => {
    if (!navigator.onLine) {
      handleNetworkChange();
    }
  });
</script>