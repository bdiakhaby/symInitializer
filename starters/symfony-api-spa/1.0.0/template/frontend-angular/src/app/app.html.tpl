<header class="topbar">
  <a routerLink="/" class="brand">[[ project.title ]]</a>
  <nav aria-label="Navigation principale">
    @if (auth.isAuthenticated()) {
      <button type="button" (click)="logout()">Se déconnecter</button>
    } @else {
      <a routerLink="/login">Se connecter</a>
    }
  </nav>
</header>
<main>
  <router-outlet />
</main>
