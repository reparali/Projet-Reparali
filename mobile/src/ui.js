import React from 'react';
import { View, Text, TouchableOpacity, TextInput, StyleSheet, ActivityIndicator } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import {C} from './theme';
import {KeyboardInput} from './keyboard';
export const styles=StyleSheet.create({
  page:{flex:1,backgroundColor:C.bg},
  content:{paddingHorizontal:20,paddingBottom:46},
  title:{fontSize:30,fontWeight:'900',color:C.text,letterSpacing:-.85},
  subtitle:{fontSize:13,color:C.muted,lineHeight:20},
  card:{backgroundColor:C.panel,borderRadius:23,padding:19,borderWidth:2,borderColor:C.line},
  label:{color:C.subtle,fontWeight:'700',fontSize:12,marginBottom:8,letterSpacing:.1},
  input:{backgroundColor:'#FFFFFF',borderRadius:15,borderWidth:1,borderColor:C.line,
    color:C.text,paddingHorizontal:15,paddingVertical:14,fontSize:15,marginBottom:17},
  btn:{backgroundColor:C.accent,borderRadius:16,paddingVertical:15,paddingHorizontal:16,alignItems:'center',
    justifyContent:'center',flexDirection:'row',gap:8,minHeight:51},
  btnText:{color:C.dark,fontSize:14,fontWeight:'900'},
  ghost:{backgroundColor:C.panelAlt,borderWidth:1,borderColor:C.line,borderRadius:16,
    paddingVertical:14,paddingHorizontal:15,alignItems:'center',justifyContent:'center',flexDirection:'row',gap:8,minHeight:49},
  ghostText:{color:C.text,fontSize:13,fontWeight:'800'},
  row:{flexDirection:'row',alignItems:'center'},
  line:{height:1,backgroundColor:C.line,marginVertical:15},
  heading:{color:C.text,fontWeight:'900',fontSize:19,letterSpacing:-.4},
  muted:{color:C.muted,fontSize:13}
});
export function Icon({name,size=20,color=C.text}){return <Ionicons name={name} size={size} color={color}/>}
export function Button({title,onPress,icon,secondary=false,danger=false,disabled=false,style}){
  return <TouchableOpacity accessibilityRole="button" disabled={disabled} onPress={onPress} activeOpacity={.82} style={[secondary?styles.ghost:styles.btn,danger&&{backgroundColor:'#A52A21'},disabled&&{opacity:.5},style]}>
    {icon&&<Icon name={icon} size={19} color={secondary?C.text:danger?C.white:C.dark}/>}
    <Text style={[secondary?styles.ghostText:styles.btnText,danger&&{color:C.white}]}>{title}</Text>
  </TouchableOpacity>;
}
export function Field({label,value,onChangeText,placeholder,keyboardType='default',multiline=false,autoCapitalize='sentences',maxLength,editable=true}){
  return <View><Text style={styles.label}>{label}</Text><KeyboardInput accessibilityLabel={label} editable={editable} value={String(value??'')} onChangeText={onChangeText} placeholder={placeholder} placeholderTextColor="#4A423A" keyboardType={keyboardType} autoCapitalize={autoCapitalize} maxLength={maxLength} multiline={multiline} style={[styles.input,multiline&&{minHeight:100,textAlignVertical:'top'}]}/></View>;
}
export function Section({title,action,onPress,children}){
  return <View style={{marginTop:27}}><View style={[styles.row,{justifyContent:'space-between',marginBottom:15}]}><Text style={styles.heading}>{title}</Text>{action&&<TouchableOpacity accessibilityRole="button" onPress={onPress}><Text style={{color:C.mint,fontSize:12,fontWeight:'900'}}>{action}  →</Text></TouchableOpacity>}</View>{children}</View>;
}
export function Tag({label,tone='blue'}){
 const color={green:C.mint,red:C.red,orange:C.orange,blue:C.blue,gray:C.muted}[tone]||C.blue;
 return <View style={{paddingHorizontal:11,paddingVertical:7,borderRadius:20,borderWidth:1,borderColor:color+'44',backgroundColor:color+'14',alignSelf:'flex-start'}}><Text style={{color,fontSize:11,fontWeight:'900'}}>{label}</Text></View>;
}
export function Empty({icon='file-tray-outline',title,description}){
 return <View style={{padding:29,alignItems:'center',gap:12,backgroundColor:C.panel,borderRadius:23,borderWidth:1,borderColor:C.lineSoft}}><View style={{width:62,height:62,borderRadius:22,backgroundColor:C.panelAlt,alignItems:'center',justifyContent:'center'}}><Icon name={icon} color={C.mint} size={30}/></View><Text style={{fontSize:16,fontWeight:'900',color:C.text,textAlign:'center'}}>{title}</Text><Text style={{fontSize:12,color:C.muted,textAlign:'center',lineHeight:19}}>{description}</Text></View>
}
export function CircleIcon({name,color=C.mint,size=44}){return <View style={{height:size,width:size,borderRadius:15,alignItems:'center',justifyContent:'center',backgroundColor:color+'19',borderWidth:1,borderColor:color+'25'}}><Icon name={name} color={color} size={21}/></View>}
export function Loading(){return <View style={{padding:30}}><ActivityIndicator color={C.mint}/></View>}
