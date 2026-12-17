            </main>

            <!-- НИЖНЯ ЧАСТИНА АДМІНІСТРАТИВНОЇ ПАНЕЛІ -->

            <footer class="admin-footer">

                <div class="admin-footer-left">

                    © 2026 KidSpace. Усі права захищені.

                </div>

                <div class="admin-footer-right">

                    Панель адміністратора · Версія 1.0

                </div>

            </footer>

        </div>

    </div>

    <!-- МОБІЛЬНЕ НАВІГАЦІЙНЕ МЕНЮ -->

    <script>

        document.addEventListener("DOMContentLoaded", function () {

            const sidebar = document.getElementById("adminSidebar");

            const menuToggle = document.getElementById("adminMenuToggle");

            const overlay = document.getElementById("adminSidebarOverlay");

            if (!sidebar || !menuToggle || !overlay) {
                return;
            }

            // Відкриття меню
            function openSidebar() {

                sidebar.classList.add("open");

                overlay.hidden = false;

                menuToggle.setAttribute("aria-expanded", "true");

                document.body.classList.add("sidebar-open");
            }

            // Закриття меню
            function closeSidebar() {

                sidebar.classList.remove("open");

                overlay.hidden = true;

                menuToggle.setAttribute("aria-expanded", "false");

                document.body.classList.remove("sidebar-open");
            }

            // Натискання кнопки меню
            menuToggle.addEventListener("click", function () {

                if (sidebar.classList.contains("open")) {

                    closeSidebar();

                } else {

                    openSidebar();

                }
            });

            // Натискання за межами меню
            overlay.addEventListener("click", closeSidebar);

            // Закриття клавішею Escape
            document.addEventListener("keydown", function (event) {

                if (event.key === "Escape") {

                    closeSidebar();

                }
            });

            // Закриття після вибору розділу
            sidebar.querySelectorAll("a").forEach(function (link) {

                link.addEventListener("click", closeSidebar);

            });

            // Адаптація під розмір екрана
            window.addEventListener("resize", function () {

                if (window.innerWidth > 900) {

                    closeSidebar();

                }
            });

        });

    </script>

<script src="<?= e(url("js/admin/ui.js")) ?>?v=<?= filemtime(__DIR__ . "/../../js/admin/ui.js") ?>"
        defer>
</script>

    <!-- ПІДКЛЮЧЕННЯ JAVASCRIPT ПОТОЧНОЇ СТОРІНКИ -->

    <?php if (!empty($pageScript)): ?>

        <script src="<?= e(url("js/admin/" . $pageScript)) ?>?v=<?= filemtime(__DIR__ . "/../../js/admin/" . $pageScript) ?>"
                defer>
        </script>

    <?php endif; ?>

</body>

</html>