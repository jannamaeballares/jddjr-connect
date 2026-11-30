
document.addEventListener("DOMContentLoaded", function () {

    // =========================
    // CURRENT DATE AND TIME
    // =========================

    const currentDate = document.getElementById("currentDate");

    function updateDateTime() {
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

        const firstDay = new Date(
            currentYear,
            currentMonth,
            1
        ).getDay();

        const totalDays = new Date(
            currentYear,
            currentMonth + 1,
            0
        ).getDate();

        const today = new Date();

        monthDisplay.textContent = new Date(
            currentYear,
            currentMonth
        ).toLocaleString("en-US", {
            month: "long",
            year: "numeric"
        });

        calendarDates.innerHTML = "";

        // Empty spaces before the first day
        for (let i = 0; i < firstDay; i++) {

            const empty = document.createElement("div");

            empty.className = "calendar-date empty";

            calendarDates.appendChild(empty);
        }

        // Generate calendar dates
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

    previousButton.addEventListener("click", function () {

        currentMonth--;

        if (currentMonth < 0) {
            currentMonth = 11;
            currentYear--;
        }

        renderCalendar();
    });

    nextButton.addEventListener("click", function () {

        currentMonth++;

        if (currentMonth > 11) {
            currentMonth = 0;
            currentYear++;
        }

        renderCalendar();
    });

    renderCalendar();


    // =========================
    // DARK MODE
    // =========================

    const themeToggle = document.getElementById("themeToggle");

    themeToggle.addEventListener("click", function () {

        document.body.classList.toggle("dark-mode");

        const isDark = document.body.classList.contains("dark-mode");

        localStorage.setItem("jddjr-theme", isDark ? "dark" : "light");

    });

    // Restore previously selected theme
    const savedTheme = localStorage.getItem("jddjr-theme");

    if (savedTheme === "dark") {
        document.body.classList.add("dark-mode");
    }

});
