const searchInput = document.getElementById("search-room");
const roomFilter = document.getElementById("room-filter");
const roomsTable = document.getElementById("rooms-table");
const noResults = document.getElementById("no-results");

const roomRows = roomsTable.querySelectorAll("tr:not(:first-child)");

function filterRooms() {

    const searchValue = searchInput.value.toLowerCase();
    const selectedRoom = roomFilter.value;

    let visibleRooms = 0;

    roomRows.forEach(function(row) {

        const rowText = row.textContent.toLowerCase();
        const roomName = row.cells[1].textContent.trim();

        const matchesSearch = rowText.includes(searchValue);

        const matchesRoom =
            selectedRoom === "all" ||
            roomName === selectedRoom;

        if (matchesSearch && matchesRoom) {
            row.style.display = "";
            visibleRooms++;
        } else {
            row.style.display = "none";
        }

    });

    if (visibleRooms === 0) {
        noResults.style.display = "block";
    } else {
        noResults.style.display = "none";
    }
}

searchInput.addEventListener("input", filterRooms);

roomFilter.addEventListener("change", filterRooms);