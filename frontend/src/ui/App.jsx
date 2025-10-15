import React from 'react'
import { AppBar, Toolbar, Typography, IconButton, Container, Grid, Card, CardContent, Button, Box } from '@mui/material'
import MenuIcon from '@mui/icons-material/Menu'
import Dashboard from './Dashboard'

export default function App() {
  return (
    <Box sx={{ display: 'flex', minHeight: '100vh', bgcolor: 'background.default' }}>
      <AppBar position="fixed" elevation={2} color="primary">
        <Toolbar>
          <IconButton color="inherit" edge="start" sx={{ mr: 2 }}>
            <MenuIcon />
          </IconButton>
          <Typography variant="h6" noWrap component="div">CliqBetter Adnetwork</Typography>
          <Box sx={{ flexGrow: 1 }} />
          <Button color="inherit">Login</Button>
        </Toolbar>
      </AppBar>
      <Toolbar />
      <Container maxWidth="lg" sx={{ mt: 4, mb: 4 }}>
        <Grid container spacing={3}>
          <Grid item xs={12}>
            <Dashboard />
          </Grid>
        </Grid>
      </Container>
    </Box>
  )
}
