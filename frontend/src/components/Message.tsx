interface MessageProps {
  text: string
  type?: 'info' | 'error'
}

export function Message({ text, type = 'info' }: MessageProps) {
  return (
    <p className={`message message-${type}`} role={type === 'error' ? 'alert' : 'status'}>
      {text}
    </p>
  )
}
