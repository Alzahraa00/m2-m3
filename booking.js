document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("booking-form");
    const roomSelect = document.getElementById("room_id");
    const dateInput = document.getElementById("booking_date");
    const startTimeInput = document.getElementById("start_time");
    const durationInput = document.getElementById("duration");
    const numStudentsInput = document.getElementById("num_students");
    const availableBox = document.getElementById("available-times-box");
    const feedbackBox = document.getElementById("form-feedback");
    const resetBtn = document.getElementById("reset-btn");

    function showFeedback(messages, type) {
        if (!feedbackBox) return;
        feedbackBox.innerHTML = "";
        if (!messages || messages.length === 0) return;

        const div = document.createElement("div");
        div.className = type === "error" ? "booking-error" : "booking-success";

        const ul = document.createElement("ul");
        messages.forEach(function (msg) {
            const li = document.createElement("li");
            li.textContent = msg;
            ul.appendChild(li);
        });

        div.appendChild(ul);
        feedbackBox.appendChild(div);
    }

    function renderAvailableTimes(times) {
        if (!availableBox) return;
        availableBox.innerHTML = "";

        if (!Array.isArray(times) || times.length === 0) {
            const p = document.createElement("p");
            p.textContent = "No available time slots for this room and date.";
            availableBox.appendChild(p);
            return;
        }

        const label = document.createElement("p");
        label.textContent = "Available start times:";
        availableBox.appendChild(label);

        times.forEach(function (slot) {
            const btn = document.createElement("button");
            btn.type = "button";
            btn.textContent = slot;
            btn.addEventListener("click", function () {
                if (startTimeInput) {
                    startTimeInput.value = slot;
                }
            });
            availableBox.appendChild(btn);
            availableBox.appendChild(document.createTextNode(" "));
        });
    }
function fetchAvailableTimes() {
        if (!roomSelect || !dateInput) return;

        const roomId = roomSelect.value;
        const dateVal = dateInput.value;

        if (!roomId || !dateVal) {
            if (availableBox) {
                availableBox.innerHTML = "";
            }
            return;
        }

        const url = "get-available-times.php?room_id=" + encodeURIComponent(roomId) + "&date=" + encodeURIComponent(dateVal);

        fetch(url)
            .then(function (response) {
                if (!response.ok) {
                    throw new Error("Failed to load available times");
                }
                return response.json();
            })
            .then(function (data) {
                if (data.error) {
                    if (availableBox) {
                        availableBox.textContent = data.error;
                    }
                    return;
                }
                renderAvailableTimes(data.available_times || []);
            })
            .catch(function () {
                if (availableBox) {
                    availableBox.textContent = "Unable to check available times right now.";
                }
            });
    }

    if (roomSelect) {
        roomSelect.addEventListener("change", fetchAvailableTimes);
    }

    if (dateInput) {
        dateInput.addEventListener("change", fetchAvailableTimes);
    }

    if (form) {
        form.addEventListener("submit", function (event) {
            const errors = [];
            const roomId = roomSelect ? roomSelect.value : "";
            const dateVal = dateInput ? dateInput.value : "";
            const startVal = startTimeInput ? startTimeInput.value : "";
            const durationVal = durationInput ? parseInt(durationInput.value, 10) : 0;
            const studentsVal = numStudentsInput ? parseInt(numStudentsInput.value, 10) : 0;

            if (!roomId) {
                errors.push("Please select a study room.");
            }

            if (!dateVal) {
                errors.push("Please select a booking date.");
            }

            if (!startVal) {
                errors.push("Please select a start time.");
            }

            if (isNaN(durationVal) || durationVal < 1 || durationVal > 6) {
                errors.push("Duration must be between 1 and 6 hours.");
            }

            if (isNaN(studentsVal) || studentsVal < 1) {
                errors.push("Number of students must be at least 1.");
            }

            if (roomSelect && roomSelect.selectedIndex > 0 && studentsVal > 0) {
                const selectedOption = roomSelect.options[roomSelect.selectedIndex];
                const capacity = parseInt(selectedOption.getAttribute("data-capacity") || "0", 10);
                if (capacity > 0 && studentsVal > capacity) {
                    errors.push("Number of students (" + studentsVal + ") exceeds room capacity (" + capacity + ").");
                }
            }

            if (errors.length > 0) {
                event.preventDefault();
                showFeedback(errors, "error");
                feedbackBox.scrollIntoView({ behavior: "smooth", block: "nearest" });
            }
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener("click", function () {
            if (availableBox) {
                availableBox.innerHTML = "";
            }
            if (feedbackBox) {
                feedbackBox.innerHTML = "";
            }
        });
    }

    if (roomSelect && dateInput && roomSelect.value && dateInput.value) {
        fetchAvailableTimes();
    }
});