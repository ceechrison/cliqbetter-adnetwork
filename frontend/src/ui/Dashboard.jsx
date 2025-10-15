import React from 'react'
import { Grid, Card, CardContent, Typography, Divider } from '@mui/material'
import { LineChart, Line, XAxis, YAxis, Tooltip, ResponsiveContainer, CartesianGrid } from 'recharts'

const data = [
  { name: 'Mon', impressions: 4000, clicks: 240, conversions: 24 },
  { name: 'Tue', impressions: 3000, clicks: 139, conversions: 18 },
  { name: 'Wed', impressions: 2000, clicks: 980, conversions: 40 },
  { name: 'Thu', impressions: 2780, clicks: 390, conversions: 20 },
  { name: 'Fri', impressions: 1890, clicks: 480, conversions: 22 },
  { name: 'Sat', impressions: 2390, clicks: 380, conversions: 21 },
  { name: 'Sun', impressions: 3490, clicks: 430, conversions: 25 },
]

export default function Dashboard() {
  return (
    <Grid container spacing={3}>
      <Grid item xs={12} md={8}>
        <Card elevation={4}>
          <CardContent>
            <Typography variant="h6" gutterBottom>Campaign Performance</Typography>
            <Divider sx={{ mb: 2 }} />
            <ResponsiveContainer width="100%" height={300}>
              <LineChart data={data} margin={{ top: 5, right: 20, left: 0, bottom: 5 }}>
                <CartesianGrid strokeDasharray="3 3" />
                <XAxis dataKey="name" />
                <YAxis />
                <Tooltip />
                <Line type="monotone" dataKey="impressions" stroke="#2962FF" strokeWidth={2} dot={false} />
                <Line type="monotone" dataKey="clicks" stroke="#00C853" strokeWidth={2} dot={false} />
              </LineChart>
            </ResponsiveContainer>
          </CardContent>
        </Card>
      </Grid>
      <Grid item xs={12} md={4}>
        <Card elevation={4}>
          <CardContent>
            <Typography variant="h6" gutterBottom>Overview</Typography>
            <Divider sx={{ mb: 2 }} />
            <Typography>Impressions: 19,550</Typography>
            <Typography>Clicks: 3,089</Typography>
            <Typography>Conversions: 170</Typography>
          </CardContent>
        </Card>
      </Grid>
    </Grid>
  )
}
