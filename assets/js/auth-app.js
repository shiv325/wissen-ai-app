// assets/js/auth-app.js
// Smart Seat Booking System — Authenticated Frontend Logic

const API_BASE = '/wissen-ai-app/api';

// ── State ──────────────────────────────────────────────
const state = {
  currentUser: null,
  seats: [],
  selectedDate: '',
  activeZone: 'All',
  pendingSeat: null,
  myBookings: [],
  csrfToken: null,
};

// ── DOM refs ───────────────────────────────────────────
const $datePicker     = document.getElementById('datePicker');
const $seatsContainer = document.getElementById('seatsContainer');
const $zoneFilters    = document.getElementById('zoneFilters');
const $myBookings     = document.getElementById('myBookingsList');
const $modal          = document.getElementById('modalOverlay');
const $empName        = document.getElementById('empName');
const $empInitials    = document.getElementById('empInitials');
const $empBatch       = document.getElementById('empBatch');
const $scheduleInfo   = document.getElementById('scheduleInfo');
const $authSection    = document.getElementById('authSection');
const $employeeInfo   = document.getElementById('employeeInfo');
const $logoutBtn      = document.getElementById('logoutBtn');

// ── Init ───────────────────────────────────────────────
(async function init() {
  // Check authentication status
  await checkAuth();
  
  if (!state.currentUser) {
    window.location.href = '/wissen-ai-app/auth.html';
    return;
  }
  
  // Set date default to tomorrow for testing
  const tomorrow = new Date();
  tomorrow.setDate(tomorrow.getDate() + 1);
  const today = tomorrow.toISOString().split('T')[0];
  $datePicker.value = today;
  $datePicker.min   = today;
  state.selectedDate = today;

  // Load initial data
  await Promise.all([
    loadSeats(),
    loadMyBookings()
  ]);
  
  // Setup event listeners
  $datePicker.addEventListener('change', onDateChange);
  $logoutBtn.addEventListener('click', handleLogout);
})();

// ── Authentication ─────────────────────────────────────
async function checkAuth() {
  try {
    const response = await fetch(`${API_BASE}/auth/me.php`);
    const data = await response.json();
    
    if (data.success) {
      state.currentUser = data.employee;
      state.csrfToken = data.csrf_token;
      updateUserBadge();
    } else {
      state.currentUser = null;
    }
  } catch (error) {
    console.error('Auth check failed:', error);
    state.currentUser = null;
  }
}

async function handleLogout() {
  try {
    await fetch(`${API_BASE}/auth/logout.php`, { method: 'POST' });
  } catch (error) {
    console.error('Logout error:', error);
  }
  
  window.location.href = 'auth.html';
}

function updateUserBadge() {
  if (!state.currentUser) return;
  
  const user = state.currentUser;
  $empName.textContent = user.name;
  $empBatch.textContent = `B${user.batch}`;
  $empInitials.textContent = user.name.split(' ').map(w => w[0]).join('').slice(0,2).toUpperCase();
  
  // Update header auth section
  $authSection.innerHTML = `
    <div class="employee-badge">
      <div class="employee-avatar">${$empInitials.textContent}</div>
      <div>
        <div>${user.name}</div>
        <span class="batch-tag">B${user.batch}</span>
      </div>
    </div>
    <a href="profile.html" class="btn-auth">Profile</a>
    <button class="btn-auth btn-logout" onclick="handleLogout()">Logout</button>
  `;
  
  // Show employee info in sidebar
  $employeeInfo.style.display = 'block';
}

// ── Event handlers ─────────────────────────────────────
function onDateChange() {
  state.selectedDate = $datePicker.value;
  loadSeats();
}

// ── Load seats from API ─────────────────────────────────
async function loadSeats() {
  showLoading();
  const { selectedDate: date } = state;
  if (!date) return;

  try {
    const response = await fetch(`${API_BASE}/seats.php?date=${date}&employee_id=${state.currentUser.id}`);
    const data = await response.json();
    
    if (data.error && data.is_holiday) {
      showEmpty('🎉', data.error);
      updateStats([]);
      $scheduleInfo.style.display = 'none';
      return;
    }

    if (data.error) {
      showEmpty('⚠️', data.error);
      return;
    }

    state.seats = data.seats || data;
    updateStats(state.seats);
    updateScheduleInfo(data);
    buildZoneFilters(state.seats);
    renderSeats(state.seats);
    
  } catch (error) {
    console.error('Failed to load seats:', error);
    showEmpty('⚠️', 'Failed to load seats. Please try again.');
  }
}

// ── Update sidebar schedule info ───────────────────────
function updateScheduleInfo(data) {
  if (!data.employee) { $scheduleInfo.style.display='none'; return; }
  $scheduleInfo.style.display = 'block';

  const d     = new Date(strToTs(data.date));
  const week  = (getISOWeek(d) % 2) + 1;
  const day   = d.toLocaleDateString('en-US', { weekday:'long' });

  document.getElementById('infoWeek').textContent    = `Week ${week}`;
  document.getElementById('infoDay').textContent     = day;
  const allowed = document.getElementById('infoAllowed');
  allowed.textContent  = data.batch_allowed ? 'Yes' : 'No';
  allowed.className    = 'val ' + (data.batch_allowed ? 'yes' : 'no');
  const open = document.getElementById('infoOpen');
  open.textContent = data.booking_open ? 'Yes' : 'Closed';
  open.className   = 'val ' + (data.booking_open ? 'yes' : 'no');
  document.getElementById('infoWeekly').textContent = `${data.weekly_bookings || 0} / 3`;
  
  // Add batch schedule information
  const batchSchedule = document.getElementById('infoBatchSchedule');
  if (data.employee && data.employee.batch) {
    const schedule = data.employee.batch === 1 
      ? 'Mon-Wed (Week A) / Thu-Fri (Week B)'
      : 'Thu-Fri (Week A) / Mon-Wed (Week B)';
    batchSchedule.textContent = schedule;
  } else {
    batchSchedule.textContent = '-';
  }
}

// ── Stats bar ──────────────────────────────────────────
function updateStats(seats) {
  const total     = seats.length;
  const available = seats.filter(s=>s.status==='available').length;
  const booked    = seats.filter(s=>s.status==='booked').length;
  document.getElementById('statTotal').textContent     = total;
  document.getElementById('statAvailable').textContent = available;
  document.getElementById('statBooked').textContent    = booked;
}

// ── Zone filters ───────────────────────────────────────
function buildZoneFilters(seats) {
  const zones = ['All', ...new Set(seats.map(s=>s.zone))];
  $zoneFilters.innerHTML = zones.map(z =>
    `<button class="zone-btn ${z===state.activeZone?'active':''}"
      onclick="setZone('${z}')">${z}</button>`
  ).join('');
}

function setZone(zone) {
  state.activeZone = zone;
  buildZoneFilters(state.seats);
  renderSeats(state.seats);
}

// ── Render seats ───────────────────────────────────────
function renderSeats(seats) {
  const filtered = state.activeZone === 'All' ? seats
    : seats.filter(s => s.zone === state.activeZone);

  if (!filtered.length) { showEmpty('🔍','No seats in this zone'); return; }

  const groups = {};
  for (const seat of filtered) {
    if (!groups[seat.zone]) groups[seat.zone] = [];
    groups[seat.zone].push(seat);
  }

  let html = '';
  for (const [zone, zSeats] of Object.entries(groups)) {
    const avail = zSeats.filter(s=>s.status==='available').length;
    html += `
      <div class="zone-group">
        <div class="zone-header">
          <div class="zone-name">${zone}</div>
          <div class="zone-line"></div>
          <div class="zone-count">${avail} avail / ${zSeats.length}</div>
        </div>
        <div class="seats-grid">
          ${zSeats.map(seatHTML).join('')}
        </div>
      </div>`;
  }
  $seatsContainer.innerHTML = html;

  // Stagger-animate seats
  requestAnimationFrame(() => {
    document.querySelectorAll('.seat').forEach((el, i) => {
      el.style.opacity = '0';
      el.style.transform = 'scale(.85)';
      setTimeout(() => {
        el.style.transition = 'all .2s ease';
        el.style.opacity = '1';
        el.style.transform = 'scale(1)';
      }, i * 18);
    });
  });
}

function seatHTML(seat) {
  const icon  = seat.status==='available' ? ' '
              : seat.status==='booked'    ? '' : '';
  const click = seat.status==='available'
    ? `onclick="openBookingModal(${seat.id})"` : '';
  const floatClass = seat.type==='floating' ? ' floating-tag' : '';
  return `
    <div class="seat ${seat.status}${floatClass}" ${click}
         title="${seat.label} · ${seat.zone} · ${seat.status}">
      <div class="seat-icon">${icon}</div>
      <div class="seat-label">${seat.label}</div>
    </div>`;
}

// ── Booking Modal ──────────────────────────────────────
function openBookingModal(seatId) {
  const seat = state.seats.find(s => s.id === seatId);
  if (!seat || !state.currentUser) return;
  state.pendingSeat = seat;

  document.getElementById('mSeat').textContent = seat.label;
  document.getElementById('mZone').textContent = seat.zone;
  document.getElementById('mType').textContent = seat.type.charAt(0).toUpperCase() + seat.type.slice(1);
  document.getElementById('mDate').textContent = formatDate(state.selectedDate);
  document.getElementById('mEmp').textContent = state.currentUser.name;

  $modal.classList.add('open');
}

function closeModal() {
  $modal.classList.remove('open');
  state.pendingSeat = null;
}

async function confirmBooking() {
  const { pendingSeat: seat, selectedDate: date, currentUser: user } = state;
  if (!seat || !user || !date) return;

  const btn = document.getElementById('confirmBtn');
  btn.textContent = 'Requesting Booking...';
  btn.disabled = true;

  try {
    const response = await fetch(`${API_BASE}/book.php`, {
      method: 'POST',
      headers: { 
        'Content-Type': 'application/json',
        'X-CSRF-Token': state.csrfToken
      },
      body: JSON.stringify({ 
        employee_id: user.id, 
        seat_id: seat.id, 
        date: date
      }),
    });
    
    const data = await response.json();
    
    if (data.success) {
      toast(`✅ Seat booked successfully!`, 'success');
      setTimeout(() => {
        window.location.reload();
      }, 1500);
    } else {
      toast(`❌ ${data.error}`, 'error');
    }
  } catch (error) {
    toast('Network error during booking', 'error');
  } finally {
    btn.textContent = 'Confirm Booking';
    btn.disabled = false;
    closeModal();
  }
}

// ── My Bookings ────────────────────────────────────────
async function loadMyBookings() {
  if (!state.currentUser) return;

  try {
    const response = await fetch(`${API_BASE}/my_bookings.php?employee_id=${state.currentUser.id}`);
    const data = await response.json();
    const bookings = data.bookings || [];
    renderMyBookings(bookings);
  } catch (error) {
    console.error('Failed to load bookings:', error);
    renderMyBookings([]);
  }
}

function renderMyBookings(bookings) {
  if (!bookings.length) {
    $myBookings.innerHTML = '<div style="font-size:.8rem;color:var(--muted);text-align:center;margin-top:20px">No upcoming bookings</div>';
    return;
  }
  $myBookings.innerHTML = bookings.map(b => `
    <div class="booking-card" id="bc-${b.booking_id}">
      <div class="booking-date">${formatDate(b.date)}</div>
      <div class="booking-seat">${b.seat_label}</div>
      <div class="booking-zone">${b.floor_zone} · ${b.seat_type}</div>
      <button class="booking-cancel" onclick="cancelBooking(${b.booking_id})">✕</button>
    </div>`
  ).join('');
}

async function cancelBooking(bookingId) {
  if (!state.currentUser) return;

  try {
    const response = await fetch(`${API_BASE}/cancel.php`, {
      method: 'POST',
      headers: { 
        'Content-Type': 'application/json',
        'X-CSRF-Token': state.csrfToken
      },
      body: JSON.stringify({ 
        booking_id: bookingId, 
        employee_id: state.currentUser.id 
      }),
    });
    const data = await response.json();
    if (data.success) {
      document.getElementById(`bc-${bookingId}`)?.remove();
      toast('Booking cancelled', 'info');
      loadSeats();
    } else {
      toast(data.error, 'error');
    }
  } catch (error) {
    console.error('Cancel failed:', error);
    toast('Failed to cancel booking', 'error');
  }
}

// ── UI Helpers ─────────────────────────────────────────
function showLoading() {
  $seatsContainer.innerHTML = `
    <div class="loading-state">
      <div class="loading-spinner"></div>
      <div style="font-size:.82rem;color:var(--muted)">Loading seats…</div>
    </div>`;
}

function showEmpty(icon, msg) {
  $seatsContainer.innerHTML = `
    <div class="empty-state">
      <div class="empty-icon">${icon}</div>
      <div class="empty-text">${msg}</div>
    </div>`;
}

let toastTimer;
function toast(msg, type = 'info') {
  const el = document.getElementById('toast');
  el.textContent = msg;
  el.className   = `show ${type}`;
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => el.classList.remove('show'), 3500);
}

function formatDate(dateStr) {
  return new Date(strToTs(dateStr)).toLocaleDateString('en-IN', {
    weekday:'short', day:'numeric', month:'short', year:'numeric'
  });
}

function strToTs(dateStr) {
  const [y,m,d] = dateStr.split('-').map(Number);
  return new Date(y, m-1, d).getTime();
}

function getISOWeek(d) {
  const date = new Date(Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()));
  date.setUTCDate(date.getUTCDate() + 4 - (date.getUTCDay() || 7));
  const yearStart = new Date(Date.UTC(date.getUTCFullYear(), 0, 1));
  return Math.ceil((((date - yearStart) / 86400000) + 1) / 7);
}

// Week view functionality
async function showWeekView() {
  if (!state.currentUser) return;
  
  const weekModal = document.getElementById('weekModalOverlay');
  const currentWeek = new Date();
  const weekString = `${currentWeek.getFullYear()}-W${Math.ceil((currentWeek.getDate() + new Date(currentWeek.getFullYear(), currentWeek.getMonth(), 1).getDay()) / 7)}`;
  
  try {
    const response = await fetch(`${API_BASE}/week-allocation.php?week=${weekString}&employee_id=${state.currentUser.id}`);
    const data = await response.json();
    
    if (data.success) {
      renderWeekView(data);
      weekModal.style.display = 'flex';
    } else {
      toast(data.error || 'Failed to load week view', 'error');
    }
  } catch (error) {
    toast('Network error loading week view', 'error');
  }
}

function renderWeekView(data) {
  // Update week summary
  document.getElementById('weekRange').textContent = data.date_range.start_display + ' - ' + data.date_range.end_display;
  document.getElementById('weekBatch').textContent = 'Batch ' + data.employee.batch;
  document.getElementById('weekSchedule').textContent = data.batch_schedule.schedule;
  document.getElementById('weekBookings').textContent = data.summary.weekly_bookings_count + ' / 3';
  
  // Render week days
  const weekDaysContainer = document.getElementById('weekDays');
  weekDaysContainer.innerHTML = data.days.map(day => {
    const isHoliday = day.is_holiday;
    const isAllowed = day.batch_allowed;
    const availableSeats = day.seats.filter(s => s.status === 'available').length;
    const totalSeats = day.seats.length;
    
    return `
      <div class="week-day ${isHoliday ? 'holiday' : ''} ${!isAllowed ? 'not-allowed' : ''}">
        <div class="day-header">
          <div class="day-name">${day.day_name}</div>
          <div class="day-date">${day.date}</div>
          <div class="day-status">
            ${isHoliday ? 'Holiday' : isAllowed ? 'Allowed' : 'Off Day'}
          </div>
        </div>
        <div class="day-seats">
          <div class="seat-stats">
            <span class="available">${availableSeats}</span> / <span class="total">${totalSeats}</span> seats
          </div>
          ${!isHoliday ? `
            <div class="seat-types">
              <div class="seat-type">
                <span class="type-label">Fixed:</span>
                <span class="type-count">${day.seats.filter(s => s.type === 'fixed' && s.status === 'available').length}</span>
              </div>
              <div class="seat-type">
                <span class="type-label">Floating:</span>
                <span class="type-count">${day.seats.filter(s => s.type === 'floating' && s.status === 'available').length}</span>
              </div>
            </div>
          ` : ''}
        </div>
      </div>
    `;
  }).join('');
}

function closeWeekModal() {
  document.getElementById('weekModalOverlay').style.display = 'none';
}

// Close modal on overlay click
$modal.addEventListener('click', e => { if (e.target === $modal) closeModal(); });
document.getElementById('weekModalOverlay').addEventListener('click', e => { 
  if (e.target.id === 'weekModalOverlay') closeWeekModal(); 
});

// Keyboard ESC to close modal
document.addEventListener('keydown', e => { 
  if (e.key === 'Escape') {
    closeModal();
    closeWeekModal();
  }
});
