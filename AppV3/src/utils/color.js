/**
 * 颜色工具：由基色推导渐变（工作台菜单明快渐变方案）
 */

/** 将 #RRGGBB 十六进制色按 ratio(0~1) 向白色提亮 */
export function lightenHex(hex, ratio) {
  const m = /^#?([0-9a-f]{6})$/i.exec(hex || '')
  if (!m) return hex
  const num = parseInt(m[1], 16)
  const r = (num >> 16) & 255
  const g = (num >> 8) & 255
  const b = num & 255
  const mix = (c) => Math.round(c + (255 - c) * ratio)
  return `#${[mix(r), mix(g), mix(b)].map(c => c.toString(16).padStart(2, '0')).join('')}`
}

/** 由基色生成 135° 浅→深渐变（浅端提亮 22%） */
export function gradientFrom(hex) {
  return `linear-gradient(135deg, ${lightenHex(hex, 0.22)} 0%, ${hex} 100%)`
}

/** 由基色生成同色系柔和投影 rgba */
export function shadowFrom(hex, alpha = 0.28) {
  const m = /^#?([0-9a-f]{6})$/i.exec(hex || '')
  if (!m) return `rgba(61, 109, 247, ${alpha})`
  const num = parseInt(m[1], 16)
  return `rgba(${(num >> 16) & 255}, ${(num >> 8) & 255}, ${num & 255}, ${alpha})`
}

/** 渐变图标样式：基色→135°渐变 + 同色系柔影（与工作台菜单一致） */
export function gradientIconStyle(base, alpha = 0.28) {
  return {
    background: gradientFrom(base),
    boxShadow: `0 4rpx 12rpx ${shadowFrom(base, alpha)}`
  }
}

/** 头像占位色板（与工作台菜单 8 分组色板同源） */
const AVATAR_COLORS = ['#3D6DF7', '#FF7D35', '#2F9E6E', '#7C5CE7', '#2DA8A8', '#D9821B', '#F2608C', '#5B6B8C']

/** 头像占位样式：按姓名哈希取色，渐变+柔影，同名同色 */
export function avatarStyle(seed) {
  const s = String(seed || '')
  let hash = 0
  for (let i = 0; i < s.length; i++) hash = (hash * 31 + s.charCodeAt(i)) >>> 0
  return gradientIconStyle(AVATAR_COLORS[hash % AVATAR_COLORS.length], 0.25)
}
