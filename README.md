Smart Seat Booking System

Components:
- Backend: FastAPI (backend/app)
- Frontend: Streamlit (frontend)
- DB: MySQL (docker-compose)
- Cache/lock: Redis

Quick start (with Docker):

1. Copy .env.example to .env and adjust if needed.
2. Run:

```bash
docker-compose up --build
```

3. Backend API: http://localhost:8000
4. Streamlit UI: http://localhost:8501

Notes:
- The backend exposes endpoints to initialize users/seats, run allocation, fetch availability, book and block seats.
- Booking cutoff: bookings allowed until 16:00 previous day; enforced server-side.
- Use Redis locks to prevent double-booking.
