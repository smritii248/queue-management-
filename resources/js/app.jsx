import '../css/app.css';
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import CustomerPage from './pages/CustomerPage';
import StaffLogin from './pages/StaffLogin';
import StaffDashboard from './pages/StaffDashboard';

// The Blade shell sets data-page; each Laravel route renders the same shell with a different page.
const PAGES = {
    customer: CustomerPage,
    login: StaffLogin,
    dashboard: StaffDashboard,
};

const root = document.getElementById('root');
const Page = PAGES[root.dataset.page];

createRoot(root).render(
    <StrictMode>
        <Page />
    </StrictMode>,
);
