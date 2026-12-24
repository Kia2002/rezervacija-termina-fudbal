import { Route, Routes } from 'react-router'
import { Layout } from './components/Layout'
import { ProtectedRoute } from './components/ProtectedRoute'
import { HomePage } from './pages/HomePage'
import { LoginPage } from './pages/LoginPage'
import { MyReservationsPage } from './pages/MyReservationsPage'
import { NotFoundPage } from './pages/NotFoundPage'
import { PitchPage } from './pages/PitchPage'
import { RegisterPage } from './pages/RegisterPage'
import { SportsCenterPage } from './pages/SportsCenterPage'

export default function App() {
  return (
    <Routes>
      <Route element={<Layout />}>
        <Route index element={<HomePage />} />
        <Route path="centri/:id" element={<SportsCenterPage />} />
        <Route path="tereni/:id" element={<PitchPage />} />
        <Route path="prijava" element={<LoginPage />} />
        <Route path="registracija" element={<RegisterPage />} />
        <Route element={<ProtectedRoute />}>
          <Route path="moje-rezervacije" element={<MyReservationsPage />} />
        </Route>
        <Route path="*" element={<NotFoundPage />} />
      </Route>
    </Routes>
  )
}
