import React, {createContext, useContext, useEffect, useRef, useState, useCallback} from 'react';
import {Keyboard, Platform, ScrollView, TextInput, View, useWindowDimensions} from 'react-native';

const InputContext = createContext(null);

// Native resize is the primary mechanism; this is also a fallback on older Android.
export function useKeyboardVisible() {
  const {height} = useWindowDimensions();
  const largest = useRef(height);
  largest.current = Math.max(largest.current, height);
  const [visible, setVisible] = useState(() => Keyboard.isVisible?.() ?? false);
  useEffect(() => {
    const show = Keyboard.addListener('keyboardDidShow', () => setVisible(true));
    const hide = Keyboard.addListener('keyboardDidHide', () => setVisible(false));
    return () => {show.remove(); hide.remove();};
  }, []);
  return visible || (Platform.OS === 'android' && largest.current - height > 120);
}

export function KeyboardInput({onFocus, onBlur, ...props}) {
  const context = useContext(InputContext);
  const input = useRef(null);
  return <TextInput {...props} ref={input}
    onFocus={e => {context?.focus(input.current); onFocus?.(e);}}
    onBlur={e => {context?.blur(input.current); onBlur?.(e);}} />;
}

// Scroll only the container that owns the focused field. No fixed keyboard height.
export function KeyboardScroll({children, onScroll, onLayout, contentContainerStyle, style, ...props}) {
  const viewport = useRef(null);
  const scroll = useRef(null);
  const focused = useRef(null);
  const position = useRef(0);
  const top = useRef(null);
  const timer = useRef(null);
  const mounted = useRef(true);
  const visible = useKeyboardVisible();
  const [extra, setExtra] = useState(0);

  const ensureVisible = useCallback(() => {
    clearTimeout(timer.current);
    timer.current = setTimeout(() => {
      if (!mounted.current || !focused.current || !viewport.current || !scroll.current) return;
      const field = focused.current;
      viewport.current.measureInWindow((_x, y, _w, h) => {
        if (!mounted.current || focused.current !== field || h <= 0) return;
        const keyboardY = top.current ?? Keyboard.metrics?.()?.screenY;
        const bottom = Number.isFinite(keyboardY) ? Math.min(y+h, keyboardY) : y+h;
        // Reserve only the part still covered after the system has resized the window.
        const overlap = Platform.OS === 'android' && Number.isFinite(keyboardY)
          ? Math.max(0, Math.min(h-72, y+h-keyboardY)) : 0;
        setExtra(overlap);
        field.measureInWindow((_fx, fy, _fw, fh) => {
          if (!mounted.current || focused.current !== field || fh <= 0) return;
          const lower = bottom-28;
          const upper = y+12;
          let delta = 0;
          if (fy+fh > lower) delta = fy+fh-lower;
          else if (fy < upper) delta = fy-upper;
          if (Math.abs(delta) > 3) scroll.current?.scrollTo({y: Math.max(0, position.current+delta), animated: true});
        });
      });
    }, 90);
  }, []);

  useEffect(() => {
    mounted.current = true;
    const show = Keyboard.addListener(Platform.OS === 'ios' ? 'keyboardWillShow' : 'keyboardDidShow', e => {
      top.current = e.endCoordinates.screenY;
      ensureVisible();
    });
    const hide = Keyboard.addListener(Platform.OS === 'ios' ? 'keyboardWillHide' : 'keyboardDidHide', () => {
      top.current = null;
      clearTimeout(timer.current);
      setExtra(0);
    });
    return () => {mounted.current = false; clearTimeout(timer.current); show.remove(); hide.remove();};
  }, [ensureVisible]);
  useEffect(() => {if (visible) ensureVisible(); else {top.current = null; setExtra(0);}}, [visible, ensureVisible]);

  const context = {
    focus: field => {focused.current = field; ensureVisible();},
    blur: field => {if (focused.current === field) focused.current = null;},
  };
  return <View ref={viewport} collapsable={false} style={[{flex:1,minHeight:0},style]}
    onLayout={e => {onLayout?.(e); if (focused.current) ensureVisible();}}>
    <InputContext.Provider value={context}>
      <ScrollView {...props} ref={scroll} style={{flex:1,minHeight:0,marginBottom:extra}}
        contentContainerStyle={[contentContainerStyle, visible && {justifyContent:'flex-start',paddingBottom:96}]}
        keyboardShouldPersistTaps="handled" keyboardDismissMode="none" scrollEventThrottle={16}
        onLayout={() => {if (focused.current) ensureVisible();}}
        onScroll={e => {position.current=e.nativeEvent.contentOffset.y;onScroll?.(e);}}>
        {children}
      </ScrollView>
    </InputContext.Provider>
  </View>;
}
