import { useState } from 'react'
import { Button } from './Button'

interface ConfirmButtonProps {
  label: string
  confirmLabel: string
  disabled?: boolean
  onConfirm: () => void
}

export function ConfirmButton({ label, confirmLabel, disabled, onConfirm }: ConfirmButtonProps) {
  const [isConfirming, setIsConfirming] = useState(false)

  if (!isConfirming) {
    return (
      <Button variant="secondary" onClick={() => setIsConfirming(true)}>
        {label}
      </Button>
    )
  }

  return (
    <>
      <Button variant="danger" disabled={disabled} onClick={onConfirm}>
        {confirmLabel}
      </Button>
      <Button variant="secondary" disabled={disabled} onClick={() => setIsConfirming(false)}>
        Ne
      </Button>
    </>
  )
}
