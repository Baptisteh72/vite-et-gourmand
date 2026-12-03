 <footer class="bg-dark text-light pt-5 pb-3 mt-auto">
    <div class="container">
      <div class="row g-4">
        <div class="col-md-4">
          <h3 class="h5 text-warning fw-bold">Vite &amp; Gourmand</h3>
          <p class="small text-secondary">Traiteur événementiel artisanal à Bordeaux.<br>Une cuisine généreuse par Julie &amp; José.</p>
        </div>
        <div class="col-md-4">
          <h3 class="h5 text-warning fw-bold">Nos horaires (7j/7)</h3>
          <ul class="list-unstyled small">
            <li>Lundi au Vendredi : 09h00 - 19h00</li>
            <li>Samedi : 09h00 - 20h00</li>
            <li>Dimanche : 10h00 - 16h00</li>
          </ul>
        </div>
        <div class="col-md-4">
          <h3 class="h5 text-warning fw-bold">Informations légales</h3>
          <ul class="list-unstyled small">
            <li><a href="mentions-legales.php" class="text-light text-decoration-underline">Mentions légales</a></li>
            <li><a href="cgv.php" class="text-light text-decoration-underline">Conditions Générales de Vente (CGV)</a></li>
            <li><a href="contact.php" class="text-light text-decoration-underline">Nous contacter</a></li>
          </ul>
        </div>
      </div>
      <hr class="border-secondary my-4">
      <p class="text-center small text-secondary mb-0">&copy; 2026 Vite &amp; Gourmand - Bordeaux - Tous droits réservés</p>
    </div>
  </footer>

  <script src="js/bootstrap.bundle.min.js"></script>
  <?php if (isset($extraScript)): ?>
    <script src="<?= htmlspecialchars($extraScript) ?>"></script>
  <?php endif; ?>
</body>
</html>