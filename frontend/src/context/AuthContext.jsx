import { createContext, useContext, useState, useEffect } from 'react'
import api from '../api/axios'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(() => {
    const saved = localStorage.getItem('pos_user')
    return saved ? JSON.parse(saved) : null
  })
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    const token = localStorage.getItem('pos_token')
    if (!token) {
      setLoading(false)
      return
    }
    // التحقق من صلاحية الجلسة عند تحميل التطبيق
    api
      .get('/me')
      .then((res) => {
        setUser(res.data.user)
        localStorage.setItem('pos_user', JSON.stringify(res.data.user))
      })
      .catch(() => {
        localStorage.removeItem('pos_token')
        localStorage.removeItem('pos_user')
        setUser(null)
      })
      .finally(() => setLoading(false))
  }, [])

  async function login(username, password) {
    const res = await api.post('/login', { username, password })
    localStorage.setItem('pos_token', res.data.token)
    localStorage.setItem('pos_user', JSON.stringify(res.data.user))
    setUser(res.data.user)
    return res.data.user
  }

  async function logout() {
    try {
      await api.post('/logout')
    } catch (e) {
      // تجاهل الخطأ والمتابعة بتسجيل الخروج محليًا
    }
    localStorage.removeItem('pos_token')
    localStorage.removeItem('pos_user')
    setUser(null)
  }

  function hasPermission(permissionName) {
    if (!user) return false
    if (user.role.name === 'admin') return true
    return user.permissions?.includes(permissionName)
  }

  return (
    <AuthContext.Provider value={{ user, loading, login, logout, hasPermission }}>
      {children}
    </AuthContext.Provider>
  )
}

export function useAuth() {
  return useContext(AuthContext)
}
