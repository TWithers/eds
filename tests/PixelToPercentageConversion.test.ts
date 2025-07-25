import { describe, it, expect } from 'vitest'

describe('Pixel to Percentage Conversion Tests', () => {
  describe('Basic Conversion Logic', () => {
    it('should convert pixel coordinates to correct percentages within bounds', () => {
      const imageWidth = 1151
      const imageHeight = 793
      
      // Test cases within image bounds
      const testCases = [
        // Top-left corner
        { x: 0, y: 0, expectedLeft: 0, expectedTop: 0 },
        // Center of image
        { x: 575, y: 396, expectedLeft: 49.956, expectedTop: 49.937 },
        // Bottom-right corner
        { x: 1151, y: 793, expectedLeft: 100, expectedTop: 100 },
        // Quarter positions
        { x: 287, y: 198, expectedLeft: 24.935, expectedTop: 24.969 },
        { x: 863, y: 595, expectedLeft: 74.978, expectedTop: 75.031 }
      ]
      
      testCases.forEach(({ x, y, expectedLeft, expectedTop }) => {
        const leftPercent = (x / imageWidth) * 100
        const topPercent = (y / imageHeight) * 100
        
        expect(leftPercent).toBeCloseTo(expectedLeft, 2)
        expect(topPercent).toBeCloseTo(expectedTop, 2)
        
        // Ensure percentages are within valid range
        expect(leftPercent).toBeGreaterThanOrEqual(0)
        expect(leftPercent).toBeLessThanOrEqual(100)
        expect(topPercent).toBeGreaterThanOrEqual(0)
        expect(topPercent).toBeLessThanOrEqual(100)
      })
    })
    
    it('should handle edge cases at image boundaries correctly', () => {
      const imageWidth = 1151
      const imageHeight = 793
      
      // Exact boundary coordinates should result in exactly 100%
      expect((imageWidth / imageWidth) * 100).toBe(100)
      expect((imageHeight / imageHeight) * 100).toBe(100)
      
      // Just inside boundaries should be less than 100%
      expect(((imageWidth - 1) / imageWidth) * 100).toBeLessThan(100)
      expect(((imageHeight - 1) / imageHeight) * 100).toBeLessThan(100)
    })
  })
  
  describe('Problem Cases from User Report', () => {
    it('should handle coordinates that exceed image dimensions', () => {
      const imageWidth = 1151
      const imageHeight = 793
      
      // User reported cases that cause issues
      const problemCases = [
        { x: 1220, y: 427, description: 'Journal site 2 coordinates' },
        { x: 325, y: 913, description: 'Sonar position with high Y' }
      ]
      
      problemCases.forEach(({ x, y, description }) => {
        const leftPercent = (x / imageWidth) * 100
        const topPercent = (y / imageHeight) * 100
        
        console.log(`${description}: x=${x}, y=${y} -> left=${leftPercent.toFixed(2)}%, top=${topPercent.toFixed(2)}%`)
        
        if (x > imageWidth) {
          expect(leftPercent).toBeGreaterThan(100)
          console.log(`  WARNING: X coordinate ${x} exceeds image width ${imageWidth}`)
        }
        
        if (y > imageHeight) {
          expect(topPercent).toBeGreaterThan(100)
          console.log(`  WARNING: Y coordinate ${y} exceeds image height ${imageHeight}`)
        }
      })
    })
    
    it('should demonstrate safe clamping approach', () => {
      const imageWidth = 1151
      const imageHeight = 793
      
      const clampedConversion = (x: number, y: number, width: number, height: number) => {
        // Clamp coordinates to image bounds
        const clampedX = Math.max(0, Math.min(x, width))
        const clampedY = Math.max(0, Math.min(y, height))
        
        return {
          left: (clampedX / width) * 100,
          top: (clampedY / height) * 100,
          clamped: clampedX !== x || clampedY !== y
        }
      }
      
      // Test with problematic coordinates
      const result1 = clampedConversion(1220, 427, imageWidth, imageHeight)
      expect(result1.left).toBeLessThanOrEqual(100)
      expect(result1.clamped).toBe(true)
      expect(result1.left).toBe(100) // Should be clamped to right edge
      
      const result2 = clampedConversion(325, 913, imageWidth, imageHeight)
      expect(result2.top).toBeLessThanOrEqual(100)
      expect(result2.clamped).toBe(true)
      expect(result2.top).toBe(100) // Should be clamped to bottom edge
      
      // Test with valid coordinates
      const result3 = clampedConversion(575, 396, imageWidth, imageHeight)
      expect(result3.left).toBeCloseTo(49.956, 2)
      expect(result3.top).toBeCloseTo(49.937, 2)
      expect(result3.clamped).toBe(false)
    })
  })
  
  describe('Alternative Approaches', () => {
    it('should test percentage-based positioning approach', () => {
      const imageWidth = 1151
      const imageHeight = 793
      
      // Alternative: Scale coordinates to always fit within bounds
      const scaleToFit = (x: number, y: number, width: number, height: number) => {
        // Find the maximum coordinate extent
        const maxX = Math.max(x, width)
        const maxY = Math.max(y, height)
        
        // Scale down if needed
        const scaleX = maxX > width ? width / maxX : 1
        const scaleY = maxY > height ? height / maxY : 1
        
        const scaledX = x * scaleX
        const scaledY = y * scaleY
        
        return {
          left: (scaledX / width) * 100,
          top: (scaledY / height) * 100,
          scaled: scaleX < 1 || scaleY < 1
        }
      }
      
      const result = scaleToFit(1220, 427, imageWidth, imageHeight)
      expect(result.left).toBeLessThanOrEqual(100)
      expect(result.top).toBeLessThanOrEqual(100)
      expect(result.scaled).toBe(true)
    })
    
    it('should test warning approach', () => {
      const imageWidth = 1151
      const imageHeight = 793
      
      const convertWithWarning = (x: number, y: number, width: number, height: number) => {
        const leftPercent = (x / width) * 100
        const topPercent = (y / height) * 100
        
        const warnings = []
        if (x > width) warnings.push(`X coordinate ${x} exceeds image width ${width}`)
        if (y > height) warnings.push(`Y coordinate ${y} exceeds image height ${height}`)
        if (x < 0) warnings.push(`X coordinate ${x} is negative`)
        if (y < 0) warnings.push(`Y coordinate ${y} is negative`)
        
        return {
          left: leftPercent,
          top: topPercent,
          warnings
        }
      }
      
      const result = convertWithWarning(1220, 427, imageWidth, imageHeight)
      expect(result.warnings.length).toBeGreaterThan(0)
      expect(result.warnings[0]).toContain('exceeds image width')
    })
  })
  
  describe('BoardEditor Template Calculation Tests', () => {
    it('should demonstrate the clamped template calculation logic', () => {
      // These mirror the new clamped calculations in the Vue template
      const selectedBoard = {
        dimensions: {
          width: 1151,
          height: 793
        }
      }
      
      const calculateClampedStyle = (coord: { x: number, y: number, radius?: number }) => {
        const imageWidth = selectedBoard.dimensions?.width || 1151
        const imageHeight = selectedBoard.dimensions?.height || 793
        
        // Clamp coordinates to ensure percentages stay within 0-100%
        const clampedX = Math.max(0, Math.min(coord.x, imageWidth))
        const clampedY = Math.max(0, Math.min(coord.y, imageHeight))
        
        const leftPercent = (clampedX / imageWidth) * 100
        const topPercent = (clampedY / imageHeight) * 100
        const radius = coord.radius || 30
        const widthPercent = ((radius * 2) / imageWidth) * 100
        const heightPercent = ((radius * 2) / imageHeight) * 100
        
        return {
          left: `${leftPercent}%`,
          top: `${topPercent}%`,
          width: `${widthPercent}%`,
          height: `${heightPercent}%`
        }
      }
      
      // Test problematic cases - should now be clamped
      const style1 = calculateClampedStyle({ x: 1220, y: 427, radius: 30 })
      expect(style1.left).toBe('100%') // Clamped from > 100%
      expect(parseFloat(style1.top)).toBeCloseTo(53.85, 1) // Y within bounds
      
      const style2 = calculateClampedStyle({ x: 325, y: 913, radius: 25 })
      expect(parseFloat(style2.left)).toBeCloseTo(28.23, 1) // X within bounds
      expect(style2.top).toBe('100%') // Clamped from > 100%
      
      // Test valid case - should remain unchanged
      const style3 = calculateClampedStyle({ x: 575, y: 396, radius: 30 })
      expect(parseFloat(style3.left)).toBeCloseTo(49.96, 1)
      expect(parseFloat(style3.top)).toBeCloseTo(49.94, 1)
      
      // Test edge cases
      const style4 = calculateClampedStyle({ x: 0, y: 0, radius: 30 })
      expect(style4.left).toBe('0%')
      expect(style4.top).toBe('0%')
      
      const style5 = calculateClampedStyle({ x: 1151, y: 793, radius: 30 })
      expect(style5.left).toBe('100%')
      expect(style5.top).toBe('100%')
    })
  })
})