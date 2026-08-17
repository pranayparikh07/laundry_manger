        </main>
        
        <!-- Elegant footer credit layout -->
        <footer class="bg-white border-t border-[#f2e6e3] py-3.5 px-6 flex flex-col sm:flex-row justify-between items-center text-xs text-[#7a625e] no-print shrink-0">
            <div>
                &copy; <?php echo date('Y'); ?> <strong>Laundrify Inc.</strong> All rights reserved.
            </div>
            <div class="mt-1.5 sm:mt-0 font-medium">
                Designed and Developed by <a href="https://pranayparikh.vercel.app" target="_blank" class="text-[#cca096] hover:text-[#b38278] font-bold transition-colors underline decoration-dotted">Pranay Parikh</a>
            </div>
        </footer>

    </div> <!-- End Main Content Area Wrapper -->

    <!-- JQuery CDN -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" crossorigin="anonymous"></script>
    <!-- Bootstrap Bundle with Popper JS CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>

    <!-- Drawer Navigation JavaScript -->
    <script>
        $(document).ready(function() {
            // Hamburger menu toggle click
            $("#sidebar-toggle-btn").on("click", function() {
                $("#sidebar-drawer").removeClass("-translate-x-full").addClass("translate-x-0");
                
                // Append backdrop
                if ($("#sidebar-backdrop").length === 0) {
                    $("body").append('<div id="sidebar-backdrop" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-20 lg:hidden"></div>');
                }
            });

            // Close sidebar triggers
            $(document).on("click", "#sidebar-close-btn, #sidebar-backdrop", function() {
                $("#sidebar-drawer").removeClass("translate-x-0").addClass("-translate-x-full");
                $("#sidebar-backdrop").fadeOut(200, function() {
                    $(this).remove();
                });
            });
        });
    </script>
</body>
</html>
