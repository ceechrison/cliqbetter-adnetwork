import React from 'react'
import { createRoot } from 'react-dom/client'
import { ThemeProvider, createTheme, CssBaseline } from '@mui/material'
import App from './ui/App'

const theme = createTheme({
  palette: {
    mode: 'light',
    primary: { main: '#2962FF' },
    secondary: { main: '#00C853' },
    background: { default: '#FAFAFA' }
  },
  shape: { borderRadius: 10 },
  typography: {
    fontFamily: 'Roboto, Helvetica, Arial, sans-serif',
    fontWeightMedium: 600,
  },
  components: {
    MuiButton: {
      defaultProps: { disableElevation: true },
      styleOverrides: {
        root: { textTransform: 'none' }
      }
    }
  }
})

createRoot(document.getElementById('root')).render(
  <React.StrictMode>
    <ThemeProvider theme={theme}>
      <CssBaseline />
      <App />
    </ThemeProvider>
  </React.StrictMode>
)
