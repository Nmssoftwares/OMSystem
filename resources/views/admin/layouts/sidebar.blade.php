<aside id="sidebar" class="sidebar">
   <ul class="sidebar-nav flex-grow-1" id="sidebar-nav">
      <li class="nav-item">
         <a class="nav-link {{ request()->routeIs('admin.home') ? '' : 'collapsed' }}" href="{{ route('admin.home') }}">
            <i class="bi bi-house-door-fill"></i><span>Home</span>
         </a>
      </li>
      <li class="nav-item">
         <a class="nav-link {{ request()->routeIs('admin.dashboard') ? '' : 'collapsed' }}" href="{{ route('admin.dashboard') }}">
            <i class="bi bi-speedometer2"></i><span>Dashboard</span>
         </a>
      </li>
      <li class="nav-item">
         <a class="nav-link {{ request()->routeIs('admin.settings') ? '' : 'collapsed' }}" href="{{ route('admin.settings') }}">
            <i class="bi bi-gear-fill"></i><span>Settings</span>
         </a>
      </li>
      <li class="nav-item">
         <a class="nav-link {{ request()->routeIs('admin.profile*') ? '' : 'collapsed' }}" href="{{ route('admin.profile') }}">
            <i class="bi bi-person-circle"></i><span>Profile</span>
         </a>
      </li>
   </ul>
   @include('shared.theme_toggle')
</aside>
