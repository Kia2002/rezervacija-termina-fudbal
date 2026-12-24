import { Route, Routes } from 'react-router'
import { Layout } from './components/Layout'
import { ProtectedRoute } from './components/ProtectedRoute'
import { HomePage } from './pages/HomePage'
import { LoginPage } from './pages/LoginPage'
import { ManageCenterPage } from './pages/ManageCenterPage'
import { MyReservationsPage } from './pages/MyReservationsPage'
import { NotFoundPage } from './pages/NotFoundPage'
import { PanelPage } from './pages/PanelPage'
import { PitchPage } from './pages/PitchPage'
import { PitchReservationsPage } from './pages/PitchReservationsPage'
import { RegisterPage } from './pages/RegisterPage'
import { SportsCenterPage } from './pages/SportsCenterPage'
import { UsersPage } from './pages/UsersPage'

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
        <Route element={<ProtectedRoute roles={['owner', 'admin']} />}>
          <Route path="panel" element={<PanelPage />} />
          <Route path="panel/centri/:id" element={<ManageCenterPage />} />
          <Route path="panel/rezervacije" element={<PitchReservationsPage />} />
        </Route>
        <Route element={<ProtectedRoute roles={['admin']} />}>
          <Route path="korisnici" element={<UsersPage />} />
        </Route>
        <Route path="*" element={<NotFoundPage />} />
      </Route>
    </Routes>
  )
}
