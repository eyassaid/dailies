<<<<<<< HEAD
import { Bell, ChartColumn, LayoutDashboard, ListTodo, NotebookPen, Receipt, Tags, Target, Users, Wallet } from 'lucide-vue-next'
=======
import { ChartColumn, LayoutDashboard, ListTodo, NotebookPen, Receipt, Tags, Target, Users } from 'lucide-vue-next'
>>>>>>> parent of a1484eb (bills modified and expense added)

// Shared by the sidebar and the mobile bottom bar so both highlight the same pages.
// match: route names that count as "this section".
export const NAV_LINKS = {
  dashboard: { name: 'dashboard', labelKey: 'nav.dashboard', icon: LayoutDashboard, match: ['dashboard'] },
  summary: { name: 'summary', labelKey: 'nav.summary', icon: ChartColumn, match: ['summary'] },
  tasks: { name: 'tasks', labelKey: 'nav.tasks', icon: ListTodo, match: ['tasks'] },
  diary: { name: 'diary', labelKey: 'nav.diary', icon: NotebookPen, match: ['diary', 'diary-create', 'diary-edit'] },
  goals: { name: 'goals', labelKey: 'nav.goals', icon: Target, match: ['goals'] },
  bills: { name: 'bills', labelKey: 'nav.bills', icon: Receipt, match: ['bills', 'bills-pending'] },
  // showsUnread: the sidebar puts the unread notification count next to it
  notifications: { name: 'notifications', labelKey: 'nav.notifications', icon: Bell, match: ['notifications'], showsUnread: true },
  tags: { name: 'tags', labelKey: 'nav.tags', icon: Tags, match: ['tags'] },
  adminUsers: { name: 'admin-users', labelKey: 'nav.users', icon: Users, match: ['admin-users'] },
}

/** Sidebar order. */
<<<<<<< HEAD
export const WORKSPACE_LINKS = ['dashboard', 'summary', 'tasks', 'diary', 'goals', 'expenses', 'bills', 'tags', 'notifications'].map((key) => NAV_LINKS[key])
=======
export const WORKSPACE_LINKS = ['dashboard', 'summary', 'tasks', 'diary', 'goals', 'bills', 'tags'].map((key) => NAV_LINKS[key])
>>>>>>> parent of a1484eb (bills modified and expense added)
export const ADMIN_LINKS = [NAV_LINKS.adminUsers]

/** The four destinations on the mobile bottom bar (everything else is under "More"). */
export const BOTTOM_LINKS = ['dashboard', 'tasks', 'diary', 'bills'].map((key) => NAV_LINKS[key])

export const isLinkActive = (link, routeName) => link.match.includes(routeName)
