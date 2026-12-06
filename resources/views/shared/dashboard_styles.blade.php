<style>
   .sa-dashboard {
      width: 100%;
      max-width: 1440px;
      margin-inline: auto;
   }

   .sa-metrics-grid {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 18px;
   }

   .sa-metric-card {
      background: #fff;
      min-width: 0;
      padding: 20px 18px;
      border-radius: 14px;
      box-shadow: 0 3px 14px rgba(1, 41, 112, 0.06);
      display: flex;
      align-items: center;
      gap: 16px;
      border: 1px solid #eef2f7;
      transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
   }

   .sa-metric-card:hover {
      transform: translateY(-3px);
      border-color: #d7eaf7;
      box-shadow: 0 10px 24px rgba(1, 41, 112, 0.1);
   }

   .sa-metric-icon {
      width: 52px;
      height: 52px;
      flex: 0 0 52px;
      border-radius: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
   }

   .sa-metric-val {
      font-size: clamp(20px, 1.6vw, 24px);
      font-weight: 700;
      color: #012970;
      line-height: 1.2;
      letter-spacing: -0.03em;
      font-variant-numeric: tabular-nums;
   }

   .sa-metric-lbl {
      font-size: 13px;
      color: #6c757d;
      line-height: 1.4;
      margin-top: 3px;
   }

   .sa-metric-card > div:last-child {
      min-width: 0;
   }

   .sa-workspace-heading {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 16px;
      margin: 8px 0 16px;
   }

   .sa-workspace-title {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      color: #1e293b;
      font-size: 13px;
      font-weight: 700;
      letter-spacing: 0.055em;
      text-transform: uppercase;
   }

   .sa-manage-link {
      white-space: nowrap;
      transition: color 0.2s ease;
   }

   .sa-manage-link:hover {
      color: #1e5578 !important;
   }

   /* Category cards auto-fit as new groups are added. */
   .erp-groups-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(min(100%, 420px), 1fr));
      align-items: stretch;
      gap: 20px;
   }

   /* ERP Group Box & Launcher Grid */
   .erp-group-box {
      display: flex;
      flex-direction: column;
      background: #fff;
      border-radius: 14px;
      box-shadow: 0 3px 14px rgba(1, 41, 112, 0.06);
      border: 1px solid #eef2f7;
      overflow: hidden;
      min-width: 0;
      height: 100%;
      transition: box-shadow 0.22s ease, border-color 0.22s ease;
   }

   .erp-group-box > .collapse.show {
      flex: 1 1 auto;
   }

   .erp-group-box:hover {
      border-color: #d7eaf7;
      box-shadow: 0 8px 22px rgba(1, 41, 112, 0.09);
   }

   .erp-group-header {
      background: #334e68 !important;
      color: #ffffff !important;
      min-height: 58px;
      padding: 14px 18px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      cursor: pointer;
      user-select: none;
      transition: background-color 0.2s ease;
   }

   .erp-group-header:hover {
      background: #243b53 !important;
   }

   .erp-header-left {
      display: flex;
      align-items: center;
      min-width: 0;
      gap: 10px;
      font-weight: 700;
      color: #ffffff !important;
      font-size: 15px;
   }

   .erp-header-left > span:first-of-type {
      overflow-wrap: anywhere;
   }

   .erp-header-left i {
      font-size: 18px;
      color: #ffffff !important;
   }

   .erp-header-badge {
      background: rgba(255, 255, 255, 0.2);
      color: #ffffff !important;
      font-size: 11px;
      padding: 2px 8px;
      border-radius: 20px;
      font-weight: 600;
      flex: 0 0 auto;
   }

   .erp-header-chevron {
      color: #ffffff !important;
      transition: transform 0.3s ease;
   }

   .erp-group-header.collapsed .erp-header-chevron {
      transform: rotate(180deg);
   }

   .erp-group-body {
      height: 100%;
      padding: 18px;
      background: #fff;
   }

   .erp-launcher-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(min(100%, 160px), 1fr));
      align-items: stretch;
      gap: 12px;
   }

   .erp-module-tile {
      --module-hue: 205;
      --module-accent: hsl(var(--module-hue) 58% 43%);
      --module-icon-color: hsl(var(--module-hue) 58% 41%);
      --module-icon-bg: hsl(var(--module-hue) 78% 96%);
      --module-icon-border: hsl(var(--module-hue) 56% 86%);
      --module-icon-hover-bg: hsl(var(--module-hue) 76% 91%);
      --module-icon-hover-color: hsl(var(--module-hue) 64% 34%);
      background: #fdfdfe;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      min-width: 0;
      min-height: 126px;
      padding: 16px 14px;
      text-align: center;
      text-decoration: none;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease, background-color 0.2s ease;
      position: relative;
   }

   .erp-module-tile[data-module-code="UM"] {
      --module-hue: 232;
      --module-accent: #4258b6;
      --module-icon-color: #4054b1;
      --module-icon-bg: #edf0ff;
      --module-icon-border: #d6dcff;
      --module-icon-hover-bg: #dfe5ff;
      --module-icon-hover-color: #34479d;
   }

   .erp-module-tile[data-module-code="PS"] {
      --module-hue: 181;
      --module-accent: #0c8587;
      --module-icon-color: #087b7d;
      --module-icon-bg: #e5f8f7;
      --module-icon-border: #c7ecea;
      --module-icon-hover-bg: #d2f1ef;
      --module-icon-hover-color: #06666a;
   }

   .erp-module-tile[data-module-code="AT"] {
      --module-hue: 145;
      --module-accent: #21834f;
      --module-icon-color: #197746;
      --module-icon-bg: #e9f7ee;
      --module-icon-border: #cfead8;
      --module-icon-hover-bg: #d8f0e0;
      --module-icon-hover-color: #12653a;
   }

   .erp-module-tile[data-module-code="PC"] {
      --module-hue: 38;
      --module-accent: #b97818;
      --module-icon-color: #a86b12;
      --module-icon-bg: #fff5e2;
      --module-icon-border: #f4dfb4;
      --module-icon-hover-bg: #ffebc8;
      --module-icon-hover-color: #8f570c;
   }

   .erp-module-tile[data-module-code="BA"] {
      --module-hue: 268;
      --module-accent: #724bb2;
      --module-icon-color: #6943a9;
      --module-icon-bg: #f2ecfc;
      --module-icon-border: #e0d3f5;
      --module-icon-hover-bg: #e7dcf8;
      --module-icon-hover-color: #58368f;
   }

   .erp-module-tile[data-module-code="PR"] {
      --module-hue: 345;
      --module-accent: #bd4f69;
      --module-icon-color: #b24761;
      --module-icon-bg: #fff0f3;
      --module-icon-border: #f3d2da;
      --module-icon-hover-bg: #ffe1e7;
      --module-icon-hover-color: #99364f;
   }

   .erp-module-tile:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px color-mix(in srgb, var(--module-accent) 16%, transparent);
      border-color: var(--module-accent);
      background: #fff;
   }

   .erp-module-tile:focus-visible,
   .erp-group-header:focus-visible {
      outline: 3px solid rgba(44, 111, 155, 0.35);
      outline-offset: 2px;
   }

   .erp-icon-wrapper {
      width: 52px;
      height: 52px;
      flex: 0 0 52px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border: 1px solid var(--module-icon-border);
      border-radius: 14px;
      background: linear-gradient(145deg, #fff 0%, var(--module-icon-bg) 62%, var(--module-icon-bg) 100%);
      color: var(--module-icon-color);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9), 0 3px 8px color-mix(in srgb, var(--module-accent) 12%, transparent);
      margin-bottom: 11px;
      line-height: 1;
      transition: transform 0.22s ease, background 0.22s ease, box-shadow 0.22s ease, color 0.22s ease;
   }

   .erp-icon-wrapper i {
      display: block;
      font-size: 24px;
      line-height: 1;
      -webkit-font-smoothing: antialiased;
      transition: color 0.22s ease;
   }

   .erp-module-tile:hover .erp-icon-wrapper {
      transform: scale(1.07);
      background: linear-gradient(145deg, #fff 0%, var(--module-icon-hover-bg) 68%, var(--module-icon-hover-bg) 100%);
      border-color: var(--module-accent);
      color: var(--module-icon-hover-color);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.95), 0 5px 12px color-mix(in srgb, var(--module-accent) 22%, transparent);
   }

   .erp-module-tile:hover .erp-icon-wrapper i {
      color: var(--module-icon-hover-color);
   }

   .erp-tile-label {
      font-size: 13px;
      font-weight: 600;
      color: #1e293b;
      display: block;
      line-height: 1.3;
      overflow-wrap: anywhere;
   }

   .erp-tile-code {
      font-size: 10px;
      color: #94a3b8;
      margin-top: 2px;
   }

   @media (max-width: 1199.98px) {
      .sa-metrics-grid {
         grid-template-columns: repeat(2, minmax(0, 1fr));
      }
   }

   @media (max-width: 575.98px) {
      .sa-metrics-grid {
         grid-template-columns: minmax(0, 1fr);
         gap: 12px;
      }

      .sa-metric-card {
         padding: 16px;
      }

      .sa-workspace-heading {
         align-items: flex-start;
      }

      .erp-groups-grid {
         grid-template-columns: minmax(0, 1fr);
         gap: 14px;
      }

      .erp-group-body {
         padding: 14px;
      }

      .erp-launcher-grid {
         grid-template-columns: repeat(auto-fill, minmax(min(100%, 140px), 1fr));
      }
   }
</style>
<style>
   html[data-theme="dark"] .sa-metric-card,
   html[data-theme="dark"] .erp-group-box,
   html[data-theme="dark"] .erp-group-body,
   html[data-theme="dark"] .erp-module-tile {
      color: #e2e8f0 !important;
      background-color: #1b2838 !important;
      border-color: #36475b !important;
   }

   html[data-theme="dark"] .erp-module-tile:hover {
      background-color: #22344a !important;
   }

   html[data-theme="dark"] .sa-metric-val,
   html[data-theme="dark"] .sa-workspace-title,
   html[data-theme="dark"] .erp-tile-label {
      color: #edf4fb !important;
   }

   html[data-theme="dark"] .sa-metric-lbl,
   html[data-theme="dark"] .erp-tile-code {
      color: #a6b4c6 !important;
   }

   html[data-theme="dark"] .erp-icon-wrapper {
      background: linear-gradient(145deg, #26384d 0%, color-mix(in srgb, var(--module-icon-bg) 50%, #1b2838) 100%);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, .08), 0 3px 8px color-mix(in srgb, var(--module-accent) 18%, transparent);
   }

   html[data-theme="dark"] .erp-module-tile:hover .erp-icon-wrapper {
      background: linear-gradient(145deg, #30445b 0%, color-mix(in srgb, var(--module-icon-hover-bg) 55%, #1b2838) 100%);
   }
</style>
