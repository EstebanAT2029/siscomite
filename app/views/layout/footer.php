</div> <!-- cierre container -->

<footer class="text-center py-3 mt-4 bg-white border-top">
    <small>
        <b> Gerencia de Riesgos - </b>
    </small>
    <small>
        Sistema de Comité de Créditos — SisComité © <?= date("Y") ?>
    </small>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- JS global -->
<script src="assets/js/global-alerts.js?v=<?php echo time(); ?>"></script>
<script src="assets/js/app.js?v=<?= time() ?>"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    document.addEventListener("DOMContentLoaded", function () {

        const selectorZona = document.getElementById("selectorZona");
        const formularioZona = document.getElementById("formCambiarZona");

        if (!selectorZona || !formularioZona) return;

        selectorZona.addEventListener("change", function () {

            if (!this.value) return;

            formularioZona.submit();

        });

    });
</script>
</body>
</html>
