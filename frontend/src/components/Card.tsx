import type { ReactNode } from 'react'

interface CardProps {
  title: string
  subtitle?: string
  children?: ReactNode
  actions?: ReactNode
}

export function Card({ title, subtitle, children, actions }: CardProps) {
  return (
    <article className="card">
      <h2>{title}</h2>
      {subtitle && <p className="muted">{subtitle}</p>}
      {children}
      {actions && <div className="card-actions">{actions}</div>}
    </article>
  )
}
