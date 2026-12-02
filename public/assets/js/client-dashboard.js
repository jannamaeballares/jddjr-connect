function initDashboard() {

    // =========================
    // CURRENT DATE AND TIME
    // =========================

    const currentDate = document.getElementById("currentDate");

    function updateDateTime() {
        if (!currentDate) return;

        const now = new Date();

        currentDate.textContent = now.toLocaleString("en-US", {
            weekday: "short",
            month: "short",
            day: "2-digit",
            year: "numeric",
            hour: "2-digit",
            minute: "2-digit",
            second: "2-digit",
            hour12: true
        });
    }

    if (currentDate) {
        updateDateTime();
        setInterval(updateDateTime, 1000);
    }


    // =========================
    // CALENDAR
    // =========================

    const monthDisplay = document.getElementById("calendarMonth");
    const calendarDates = document.getElementById("calendarDates");
    const previousButton = document.getElementById("prevMonth");
    const nextButton = document.getElementById("nextMonth");

    let currentMonth = new Date().getMonth();
    let currentYear = new Date().getFullYear();

    function renderCalendar() {
        if (!monthDisplay || !calendarDates) return;

        const firstDay = new Date(
            currentYear, currentMonth, 1
        ).getDay();

        const totalDays = new Date(
            currentYear, currentMonth + 1, 0
        ).getDate();

        const today = new Date();

        monthDisplay.textContent = new Date(
            currentYear, currentMonth
        ).toLocaleString("en-US", {
            month: "long",
            year: "numeric"
        });

        calendarDates.innerHTML = "";

        for (let i = 0; i < firstDay; i++) {
            const empty = document.createElement("div");
            empty.className = "calendar-date empty";
            calendarDates.appendChild(empty);
        }

        for (let day = 1; day <= totalDays; day++) {
            const dateElement = document.createElement("div");

            dateElement.className = "calendar-date";
            dateElement.textContent = day;

            if (
                day === today.getDate() &&
                currentMonth === today.getMonth() &&
                currentYear === today.getFullYear()
            ) {
                dateElement.classList.add("today");
            }

            calendarDates.appendChild(dateElement);
        }
    }

    if (previousButton) {
        previousButton.addEventListener("click", function () {
            currentMonth--;

            if (currentMonth < 0) {
                currentMonth = 11;
                currentYear--;
            }

            renderCalendar();
        });
    }

    if (nextButton) {
        nextButton.addEventListener("click", function () {
            currentMonth++;

            if (currentMonth > 11) {
                currentMonth = 0;
                currentYear++;
            }

            renderCalendar();
        });
    }

    renderCalendar();


    // =========================
    // DARK MODE
    // =========================

    const themeToggle = document.getElementById("themeToggle");

    if (themeToggle) {
        themeToggle.addEventListener("click", function () {
            document.body.classList.toggle("dark-mode");

            const isDark = document.body.classList.contains("dark-mode");

            localStorage.setItem(
                "jddjr-theme",
                isDark ? "dark" : "light"
            );
        });
    }

    const savedTheme = localStorage.getItem("jddjr-theme");

    if (savedTheme === "dark") {
        document.body.classList.add("dark-mode");
    }


    // =========================
    // REQUEST SERVICE MODAL
    // =========================

    const serviceModal = document.getElementById("serviceModal");
    const openServiceModal = document.getElementById("openServiceModal");
    const closeServiceModal = document.getElementById("closeServiceModal");
    const cancelServiceModal = document.getElementById("cancelServiceModal");

    const serviceType = document.getElementById("serviceType");
    const estimateBox = document.getElementById("estimateBox");
    const estimatePrice = document.getElementById("estimatePrice");

    function openModal() {
        if (!serviceModal) {
            console.error("Service modal was not found in dashboard.php");
            return;
        }

        serviceModal.hidden = false;
        document.body.classList.add("modal-open");
    }

    function closeModal() {
        if (!serviceModal) return;

        serviceModal.hidden = true;
        document.body.classList.remove("modal-open");
    }

    if (openServiceModal) {
        openServiceModal.addEventListener("click", openModal);
    } else {
        console.error("Request a Service button was not found.");
    }

    if (closeServiceModal) {
        closeServiceModal.addEventListener("click", closeModal);
    }

    if (cancelServiceModal) {
        cancelServiceModal.addEventListener("click", closeModal);
    }

    if (serviceModal) {
        serviceModal.addEventListener("click", function (event) {
            if (event.target === serviceModal) {
                closeModal();
            }
        });
    }

    document.addEventListener("keydown", function (event) {
        if (
            event.key === "Escape" &&
            serviceModal &&
            !serviceModal.hidden
        ) {
            closeModal();
        }
    });


    // =========================
    // SERVICE PRICE ESTIMATE
    // =========================

    if (serviceType && estimateBox && estimatePrice) {
        serviceType.addEventListener("change", function () {
            const selectedOption =
                serviceType.options[serviceType.selectedIndex];

            const price = selectedOption.dataset.price;

            if (price) {
                estimatePrice.textContent =
                    Number(price).toLocaleString("en-PH", {
                        style: "currency",
                        currency: "PHP"
                    });

                estimateBox.hidden = false;
            } else {
                estimateBox.hidden = true;
            }
        });
    }

}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initDashboard);
} else {
    initDashboard();
}
