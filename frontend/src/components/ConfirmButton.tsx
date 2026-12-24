import { useState, type MouseEvent } from 'react'
import { Button } from './Button'

interface ConfirmButtonProps {
  label: string
  confirmLabel: string
  disabled?: boolean
  onConfirm: () => void
}

export function ConfirmButton({ label, confirmLabel, disabled, onConfirm }: ConfirmButtonProps) {
  const [isConfirming, setIsConfirming] = useState(false)

  function handleConfirm(event: MouseEvent<HTMLButtonElement>) {
    const isDoubleClick = event.detail > 1

    if (!isDoubleClick) {
      onConfirm()
    }
  }

  if (!isConfirming) {
    return (
      <Button variant="secondary" onClick={() => setIsConfirming(true)}>
        {label}
      </Button>
    )
  }

  return (
    <>
      <Button variant="danger" disabled={disabled} onClick={handleConfirm}>
        {confirmLabel}
      </Button>
      <Button variant="secondary" disabled={disabled} onClick={() => setIsConfirming(false)}>
        Ne
      </Button>
    </>
  )
}
