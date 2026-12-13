<div class="container login-shell">
  <section class="login-card">
    <span class="eyebrow">JOIN PETCARE</span>
    <h1>Create your account</h1>
    <p>Start organizing your pets’ profiles, appointments and care records.</p>
    <form id="registerForm" class="login-form">
      <label>Your name<input name="name" required minlength="2" maxlength="120" autocomplete="name"></label>
      <label>Email address<input type="email" name="email" required maxlength="190" autocomplete="email"></label>
      <label>Password<input type="password" name="password" required minlength="8" maxlength="200" autocomplete="new-password"></label>
      <p class="error-message" id="registerError" aria-live="polite"></p>
      <button class="button" type="submit">Create account →</button>
    </form>
    <p class="small-note">Already registered? <a href="login.php">Sign in</a></p>
  </section>
</div>
